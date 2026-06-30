<?php

namespace App\Livewire;

use App\Models\User;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

// Módulo de comisiones (Fase E3) — BLINDADO a Dev/CEO (ruta rol:dev,ceo).
// Por vendedor y mes: base = (Marcas−IVA)+Tecnocel, comisión = base×7%, más el
// sueldo básico (lo cargan los CEOs). Total a liquidar = comisión + sueldo.
// Período = del 1 del mes al fin de mes; si es el mes en curso, hasta HOY.
class GestionComisiones extends Component
{
    #[Url]
    public string $periodo = '';

    /** Edición inline del sueldo básico por vendedor: userId => valor. */
    public array $sueldos = [];

    public function mount(): void
    {
        if ($this->periodo === '') {
            $this->periodo = Carbon::today()->format('Y-m');
        }
        foreach (User::where('rol', 'vendedor')->get() as $u) {
            $this->sueldos[$u->id] = (string) (float) $u->sueldo_basico;
        }
    }

    public function guardarSueldo(int $userId): void
    {
        $u = User::where('rol', 'vendedor')->find($userId);
        if ($u) {
            $val = (float) str_replace(',', '.', (string) ($this->sueldos[$userId] ?? 0));
            $u->update(['sueldo_basico' => max(0, $val)]);
            $this->dispatch('guardado');
        }
    }

    private function rango(): array
    {
        [$y, $m] = array_map('intval', explode('-', $this->periodo . '-01'));
        $desde = Carbon::create($y, $m, 1)->startOfMonth();
        $hasta = $desde->isSameMonth(Carbon::today()) ? Carbon::today() : $desde->copy()->endOfMonth();
        return [$desde, $hasta];
    }

    public function render()
    {
        [$desde, $hasta] = $this->rango();
        [$anio, $mes] = array_map('intval', explode('-', $this->periodo));

        $filas = User::where('rol', 'vendedor')->orderBy('name')->get()->map(function ($u) use ($desde, $hasta, $anio, $mes) {
            $c = AnalisisVentas::baseComision($u->cod_vended, $desde, $hasta);
            $m = AnalisisVentas::comisionMensual($u->cod_vended, $anio, $mes);
            $sueldo = (float) $u->sueldo_basico;
            return (object) [
                'user'            => $u,
                'marcas'          => $c['marcas'],
                'tecnocel'        => $c['tecnocel'],
                'base'            => $c['base'],
                'comision'        => $m['bruta'],           // comisión bruta del mes (puede ser negativa)
                'arrastre_previo' => $m['arrastre_previo'],  // saldo negativo que venía (≤ 0)
                'a_pagar'         => $m['a_pagar'],          // comisión a liquidar este mes (≥ 0)
                'arrastre_nuevo'  => $m['arrastre_nuevo'],   // saldo que pasa al mes siguiente (≤ 0)
                'sueldo'          => $sueldo,
                'total'           => $m['a_pagar'] + $sueldo,
            ];
        });

        return view('livewire.gestion-comisiones', [
            'filas'  => $filas,
            'desde'  => $desde,
            'hasta'  => $hasta,
            'tasa'   => AnalisisVentas::TASA_COMISION,
            'totales' => [
                'comision' => $filas->sum('comision'),
                'a_pagar'  => $filas->sum('a_pagar'),
                'sueldo'   => $filas->sum('sueldo'),
                'total'    => $filas->sum('total'),
            ],
        ]);
    }
}

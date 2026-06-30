<?php

namespace App\Livewire;

use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

// Ganancias del socio (Fase E4) — PRIVADO por CEO. El componente SOLO consulta y
// edita al usuario logueado: ningún CEO ve el % ni la parte de otro. Ruta rol:ceo.
// Base v1 = facturado neto de la empresa del período (Marcas−IVA + Tecnocel);
// la "ganancia neta" real requeriría costos (a futuro). El % es privado de cada socio.
class GestionGanancias extends Component
{
    #[Url]
    public string $periodo = '';

    /** % de participación del socio logueado (editable). */
    public string $miPorcentaje = '';

    public function mount(): void
    {
        // SOLO CEO (además de rol:ceo en la ruta). También evita el null-deref de
        // $u->porcentaje_socio si llegara sin sesión de staff.
        $u = Auth::guard('staff')->user();
        abort_unless($u?->esCeo(), 403);
        if ($this->periodo === '') {
            $this->periodo = Carbon::today()->format('Y-m');
        }
        $this->miPorcentaje = (string) (float) $u->porcentaje_socio;
    }

    public function guardar(): void
    {
        $val = (float) str_replace(',', '.', $this->miPorcentaje);
        $val = max(0, min(100, $val));
        Auth::guard('staff')->user()->update(['porcentaje_socio' => $val]);
        $this->miPorcentaje = (string) $val;
        $this->dispatch('guardado');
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

        $base = AnalisisVentas::baseComision(null, $desde, $hasta)['base'];   // toda la empresa
        $pct = (float) Auth::guard('staff')->user()->porcentaje_socio;
        $miParte = $base * $pct / 100;

        return view('livewire.gestion-ganancias', [
            'base'    => $base,
            'pct'     => $pct,
            'miParte' => $miParte,
            'desde'   => $desde,
            'hasta'   => $hasta,
        ]);
    }
}

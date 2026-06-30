<?php

namespace App\Livewire;

use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

// Análisis avanzado (Dev/CEO): curva ABC, estacionalidad, clientes que dejaron de
// comprar, artículos sin rotación e insights automáticos. Datos reales de Tango.
class Analisis extends Component
{
    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    public int $diasInactividad = 90;

    /** Clase ABC abierta para ver sus artículos (A/B/C), o null. */
    public ?string $claseSel = null;

    public function verClase(string $c): void
    {
        $this->claseSel = in_array($c, ['A', 'B', 'C'], true) ? $c : null;
    }

    public function cerrarClase(): void
    {
        $this->claseSel = null;
    }

    public function mount(): void
    {
        if ($this->desde === '') {
            $this->desde = Carbon::today()->startOfYear()->toDateString();
        }
        if ($this->hasta === '') {
            $this->hasta = Carbon::today()->toDateString();
        }
    }

    private function insights(array $abc, $dormidos, array $sinRot, array $resumen, array $resumenPrev): array
    {
        $out = [];

        if ($resumenPrev['total'] > 0) {
            $delta = round(($resumen['total'] - $resumenPrev['total']) / $resumenPrev['total'] * 100);
            $out[] = $delta >= 0
                ? ['ok', "Las ventas subieron {$delta}% vs el período anterior."]
                : ['alerta', 'Las ventas cayeron ' . abs($delta) . '% vs el período anterior.'];
        }

        if ($abc['articulos'] > 0) {
            $pctA = round($abc['clase']['A'] / $abc['articulos'] * 100);
            $out[] = ['info', "El {$pctA}% de los artículos (clase A) concentra el 80% de la venta."];
        }

        if ($dormidos->isNotEmpty()) {
            $top = $dormidos->first();
            $out[] = ['alerta', "{$dormidos->count()} clientes dejaron de comprar (hace +{$this->diasInactividad} días). El más valioso: " . \Illuminate\Support\Str::title($top->razon_social) . '.'];
        }

        if ($sinRot['total'] > 0) {
            $out[] = ['info', "{$sinRot['total']} artículos publicados no se venden hace {$this->diasInactividad} días (candidatos a liquidar)."];
        }

        return $out;
    }

    public function render()
    {
        $desde = Carbon::parse($this->desde)->startOfDay();
        $hasta = Carbon::parse($this->hasta)->endOfDay();
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }
        $dias = $desde->diffInDays($hasta) + 1;

        $abc       = AnalisisVentas::curvaABC(null, $desde, $hasta);

        // Drill-down: artículos de la clase ABC seleccionada (con nombre).
        $drill = null;
        if ($this->claseSel !== null) {
            $dela = $abc['items']->where('clase', $this->claseSel)->values();
            $top = $dela->take(300);
            $nombres = \App\Models\Producto::whereIn('codigo', $top->pluck('cod_articu'))->pluck('descripcion', 'codigo');
            $drill = [
                'clase'    => $this->claseSel,
                'total'    => $dela->count(),
                'articulos' => $top->map(fn ($a) => (object) [
                    'cod'    => $a->cod_articu,
                    'nombre' => $nombres->get($a->cod_articu, $a->cod_articu),
                    'monto'  => $a->total,
                    'cant'   => $a->cant,
                ]),
            ];
        }

        $dormidos  = AnalisisVentas::clientesDormidos(null, $this->diasInactividad);
        $sinRot    = AnalisisVentas::sinRotacion($this->diasInactividad);
        $resumen   = AnalisisVentas::resumen(null, $desde, $hasta);
        $resumenPrev = AnalisisVentas::resumen(null, $desde->copy()->subDays($dias), $desde->copy()->subDay());

        return view('livewire.analisis', [
            'abc'            => $abc,
            'estacionalidad' => AnalisisVentas::estacionalidad(),
            'dormidos'       => $dormidos,
            'sinRotacion'    => $sinRot,
            'insights'       => $this->insights($abc, $dormidos, $sinRot, $resumen, $resumenPrev),
            'actividad'      => \App\Support\Tracking::resumen($desde, $hasta),
            'drill'          => $drill,
        ]);
    }
}

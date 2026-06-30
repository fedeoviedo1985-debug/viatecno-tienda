<?php

namespace App\Livewire;

use App\Support\AnalisisVentas;
use App\Support\Dolar;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

// Módulo de Informes (Dev/CEO). Reemplaza el laberinto de menús de Tango con un
// solo lugar: elegís un período y ves ventas, rankings, categorías y rentabilidad.
class Informes extends Component
{
    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    public function mount(): void
    {
        if ($this->desde === '') {
            $this->desde = Carbon::today()->startOfMonth()->toDateString();
        }
        if ($this->hasta === '') {
            $this->hasta = Carbon::today()->toDateString();
        }
    }

    /** Atajos de período. */
    public function rango(string $cual): void
    {
        $hoy = Carbon::today();
        [$d, $h] = match ($cual) {
            'mes'        => [$hoy->copy()->startOfMonth(), $hoy],
            'mes_pasado' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()],
            'anio'       => [$hoy->copy()->startOfYear(), $hoy],
            '30'         => [$hoy->copy()->subDays(30), $hoy],
            default      => [$hoy->copy()->startOfMonth(), $hoy],
        };
        $this->desde = $d->toDateString();
        $this->hasta = $h->toDateString();
    }

    private function fechas(): array
    {
        $desde = Carbon::parse($this->desde)->startOfDay();
        $hasta = Carbon::parse($this->hasta)->endOfDay();
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }
        return [$desde, $hasta];
    }

    public function render()
    {
        [$desde, $hasta] = $this->fechas();
        $dias = $desde->diffInDays($hasta) + 1;
        $desdePrev = $desde->copy()->subDays($dias);
        $hastaPrev = $desde->copy()->subDay();

        return view('livewire.informes', [
            'resumen'      => AnalisisVentas::resumen(null, $desde, $hasta),
            'resumenPrev'  => AnalisisVentas::resumen(null, $desdePrev, $hastaPrev),
            'topProductos' => AnalisisVentas::topProductos(null, $desde, $hasta, 15),
            'topClientes'  => AnalisisVentas::topClientes(null, $desde, $hasta, 15),
            'ranking'      => AnalisisVentas::rankingVendedores($desde, $hasta),
            'categorias'   => AnalisisVentas::ventasPorCategoria(null, $desde, $hasta),
            'rentabilidad' => AnalisisVentas::rentabilidad(null, $desde, $hasta, Dolar::venta()),
            'dias'         => $dias,
        ]);
    }
}

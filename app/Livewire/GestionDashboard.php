<?php

namespace App\Livewire;

use App\Models\Venta;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Livewire\Component;

// Dashboard ejecutivo (Dev/CEO). Resumen de ventas de toda la empresa del mes:
// total + evolución, Marcas vs Tecnocel, ranking de vendedores, top clientes y
// productos. NO muestra el % ni la ganancia privada de cada socio (eso es /ganancias).
class GestionDashboard extends Component
{
    public function render()
    {
        $hoy = Carbon::today();
        $desde = $hoy->copy()->startOfMonth();
        $rango = [$desde->toDateString(), $hoy->toDateString()];

        $gross = fn (string $emp) => (float) Venta::where('empresa', $emp)
            ->whereBetween('fecha_emis', $rango)
            ->selectRaw('SUM(importe*signo) s')->value('s');

        return view('livewire.gestion-dashboard', [
            'comparativa'  => AnalisisVentas::mesActualVsAnterior(null),
            'marcas'       => $gross('marcas'),
            'tecnocel'     => $gross('tecnocel'),
            'evolucion'    => AnalisisVentas::porMes(null, 12),
            'ranking'      => AnalisisVentas::rankingVendedores($desde, $hoy),
            'topClientes'  => AnalisisVentas::topClientes(null, $desde, $hoy),
            'topProductos' => AnalisisVentas::topProductos(null, $desde, $hoy),
        ]);
    }
}

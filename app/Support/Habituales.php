<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// "Mis productos habituales": los artículos que un cliente compra más seguido
// (de su historial de ventas en Tango), para ofrecerle recompra en 1 clic.
class Habituales
{
    /**
     * Devuelve Producto (publicables) que el cliente más compra, con:
     *   ->habitual_veces  (cantidad de facturas en que aparece)
     *   ->habitual_ultima (fecha de la última compra)
     *   ->habitual_precio (precio unitario de la última compra, referencia)
     */
    public static function de(string $codClient, int $limite = 12): Collection
    {
        $agg = DB::table('venta_lineas as vl')
            ->join('ventas as v', function ($j) {
                $j->on('v.empresa', '=', 'vl.empresa')
                    ->on('v.t_comp', '=', 'vl.t_comp')
                    ->on('v.n_comp', '=', 'vl.n_comp');
            })
            ->where('v.cod_client', $codClient)
            ->where('v.t_comp', 'FAC')
            ->groupBy('vl.cod_articu')
            ->select('vl.cod_articu', DB::raw('COUNT(*) as veces'), DB::raw('MAX(v.fecha_emis) as ultima'))
            ->orderByDesc('veces')
            ->orderByDesc(DB::raw('MAX(v.fecha_emis)'))
            ->limit($limite * 3)   // de más: algunos pueden no ser publicables hoy
            ->get();

        if ($agg->isEmpty()) {
            return collect();
        }

        $codigos = $agg->pluck('cod_articu')->all();

        $productos = Producto::publicable()->whereIn('codigo', $codigos)->get()->keyBy('codigo');

        // Último precio pagado por artículo (línea más reciente del cliente).
        $precios = DB::table('venta_lineas as vl')
            ->join('ventas as v', function ($j) {
                $j->on('v.empresa', '=', 'vl.empresa')
                    ->on('v.t_comp', '=', 'vl.t_comp')
                    ->on('v.n_comp', '=', 'vl.n_comp');
            })
            ->where('v.cod_client', $codClient)
            ->whereIn('vl.cod_articu', $codigos)
            ->orderByDesc('v.fecha_emis')
            ->get(['vl.cod_articu', 'vl.precio'])
            ->unique('cod_articu')
            ->keyBy('cod_articu');

        return $agg->map(function ($a) use ($productos, $precios) {
            $p = $productos->get($a->cod_articu);
            if (! $p) {
                return null;
            }
            $p->habitual_veces = (int) $a->veces;
            $p->habitual_ultima = $a->ultima;
            $p->habitual_precio = (float) ($precios->get($a->cod_articu)->precio ?? 0);
            return $p;
        })->filter()->take($limite)->values();
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Registro liviano de eventos de comportamiento web (login, búsqueda, interés).
// Inserción directa (sin modelo/eventos Eloquent) para no agregar overhead.
class Tracking
{
    /** Registra un evento. $tipo: login | registro | busqueda | agregar. */
    public static function registrar(string $tipo, string $detalle = ''): void
    {
        $cliente = Auth::guard('web')->user();

        DB::table('eventos')->insert([
            'tipo'       => $tipo,
            'cliente_id' => $cliente?->id,
            'cod_client' => $cliente?->cod_client,
            'detalle'    => mb_substr(trim($detalle), 0, 120),
            'created_at' => now(),
        ]);
    }

    /**
     * Registra una búsqueda solo una vez por término por sesión (evita el spam
     * del filtrado en vivo letra por letra).
     */
    public static function busqueda(string $termino): void
    {
        $termino = trim($termino);
        if (mb_strlen($termino) < 3) {
            return;
        }
        $clave = mb_strtolower($termino);
        $vistos = session()->get('track_busquedas', []);
        if (in_array($clave, $vistos, true)) {
            return;
        }
        $vistos[] = $clave;
        session()->put('track_busquedas', array_slice($vistos, -100));
        self::registrar('busqueda', $termino);
    }

    /** Resumen de actividad web del período para el panel de Análisis. */
    public static function resumen(\Carbon\Carbon $desde, \Carbon\Carbon $hasta): array
    {
        $rango = fn ($q) => $q->whereBetween('created_at', [$desde, $hasta]);

        $top = fn (string $tipo) => $rango(DB::table('eventos')->where('tipo', $tipo))
            ->select('detalle', DB::raw('COUNT(*) as veces'))
            ->groupBy('detalle')->orderByDesc('veces')->limit(10)->get();

        $agregados = $top('agregar');
        $nombres = \App\Models\Producto::whereIn('codigo', $agregados->pluck('detalle'))->pluck('descripcion', 'codigo');

        return [
            'logins'           => (int) $rango(DB::table('eventos')->where('tipo', 'login'))->count(),
            'clientes_activos' => (int) $rango(DB::table('eventos'))->distinct()->count('cliente_id'),
            'busquedas'        => $top('busqueda'),
            'agregados'        => $agregados->map(fn ($a) => (object) [
                'detalle' => $nombres->get($a->detalle, $a->detalle),
                'veces'   => $a->veces,
            ]),
        ];
    }
}


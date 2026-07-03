<?php

namespace App\Support;

use App\Models\PedidoLinea;
use App\Models\Producto;
use App\Models\VentaLinea;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Definición ÚNICA de las 5 colecciones de la home. La usan tanto CarruselesHome
 * (toma 12 para el carrusel) como ColeccionLista (todo, paginado, para el "ver todo").
 * Así el carrusel y su listado completo SIEMPRE coinciden (una sola fuente de verdad).
 */
class Colecciones
{
    public const META = [
        'nuevos'      => ['titulo' => 'Nuevos ingresos',  'icono' => '✨'],
        'futuros'     => ['titulo' => 'Ingresos futuros', 'icono' => '🚚'],
        'destacados'  => ['titulo' => 'Destacados',       'icono' => '★'],
        'ofertas'     => ['titulo' => 'Ofertas',          'icono' => '🏷️'],
        'mas_pedidos' => ['titulo' => 'Los más pedidos',  'icono' => '🔥'],
    ];

    public static function existe(string $clave): bool
    {
        return isset(self::META[$clave]);
    }

    public static function titulo(string $clave): string
    {
        return self::META[$clave]['titulo'] ?? $clave;
    }

    public static function icono(string $clave): string
    {
        return self::META[$clave]['icono'] ?? '•';
    }

    /** Base para traer las VARIANTES (colores) de los grupos de la colección. */
    public static function variantesBase(string $clave): Builder
    {
        if ($clave === 'futuros') {
            return Producto::where('activo', true)
                ->where(fn ($w) => $w->where('precio_usd', '>', 0)->orWhere('precio_pesos', '>', 0))
                ->where('disponibilidad', 'en_camino');
        }

        return Producto::publicable();
    }

    /** Grupos de la colección EN ORDEN (mas_pedidos = ranking; el resto = alfabético). */
    public static function grupos(string $clave): Collection
    {
        return match ($clave) {
            'nuevos'      => self::deNuevos(),
            'futuros'     => self::variantesBase('futuros')->distinct()->orderBy('grupo')->pluck('grupo'),
            'destacados'  => Producto::publicable()->where('destacado', true)->distinct()->orderBy('grupo')->pluck('grupo'),
            'ofertas'     => self::deOfertas(),
            'mas_pedidos' => self::deMasPedidos(),
            default       => collect(),
        };
    }

    private static function deNuevos(): Collection
    {
        $desde = now()->subDays(Carruseles::nuevosDias())->toDateString();

        return Producto::publicable()
            ->where(fn ($q) => $q->where('nuevo', true)->orWhere('ingresado_at', '>=', $desde))
            ->distinct()->orderBy('grupo')->pluck('grupo');
    }

    private static function deOfertas(): Collection
    {
        // "Es oferta" = tiene precio rebajado EFECTIVO (mismo criterio que
        // Producto::enOferta y que lo que se cobra). El flag `oferta` solo no alcanza:
        // mostraría en el carrusel "Ofertas" un producto que se cobra al precio normal.
        return Producto::publicable()
            ->where(fn ($w) => $w
                ->where(fn ($u) => $u->whereNotNull('precio_oferta_usd')
                    ->where('precio_oferta_usd', '>', 0)
                    ->whereColumn('precio_oferta_usd', '<', 'precio_usd'))
                // Oferta NATIVA en pesos (Tango Via Tecno, mismo criterio que enOferta).
                ->orWhere(fn ($p) => $p->whereNotNull('precio_oferta_pesos')
                    ->where('precio_oferta_pesos', '>', 0)
                    ->whereColumn('precio_oferta_pesos', '<', 'precio_pesos')))
            ->distinct()->orderBy('grupo')->pluck('grupo');
    }

    /** Ranking de más pedidos combinando ventas de Tango y/o pedidos web (según config). */
    private static function deMasPedidos(): Collection
    {
        $origen = Carruseles::masPedidosOrigen();
        $acum = [];
        $sumar = function ($filas) use (&$acum) {
            foreach ($filas as $r) {
                $acum[$r->g] = ($acum[$r->g] ?? 0) + (float) $r->c;
            }
        };

        if ($origen === 'web' || $origen === 'ambos') {
            $sumar(PedidoLinea::query()
                ->selectRaw('productos.grupo as g, SUM(pedido_lineas.cantidad) as c')
                ->join('productos', 'productos.codigo', '=', 'pedido_lineas.codigo')
                ->join('pedidos', 'pedidos.id', '=', 'pedido_lineas.pedido_id')
                ->whereNull('pedidos.cancelado_at')->whereNull('pedidos.deleted_at')   // los cancelados/eliminados no cuentan
                ->where('productos.activo', true)->where('productos.disponibilidad', 'disponible')->where(fn ($w) => $w->where('productos.precio_usd', '>', 0)->orWhere('productos.precio_pesos', '>', 0))
                ->groupBy('productos.grupo')->get());
        }
        if ($origen === 'tango' || $origen === 'ambos') {
            $sumar(VentaLinea::query()
                ->selectRaw('productos.grupo as g, SUM(venta_lineas.cantidad) as c')
                ->join('productos', 'productos.codigo', '=', 'venta_lineas.cod_articu')
                ->where('productos.activo', true)->where('productos.disponibilidad', 'disponible')->where(fn ($w) => $w->where('productos.precio_usd', '>', 0)->orWhere('productos.precio_pesos', '>', 0))
                ->groupBy('productos.grupo')->get());
        }

        arsort($acum);

        return collect(array_keys($acum));
    }
}

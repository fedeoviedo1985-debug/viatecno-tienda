<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

// Carrito de pedido guardado en sesion (codigo => cantidad). El pedido es una
// "solicitud sujeta a confirmacion" (el stock de Tango no es verdad). En Fase C
// se traduce al Excel del GENERADOR y se le da seguimiento.
class Carrito
{
    private const KEY = 'carrito';
    private const CUPON = 'carrito_cupon';

    /** @return array<string,int> codigo => cantidad */
    public static function items(): array
    {
        return Session::get(self::KEY, []);
    }

    public static function agregar(string $codigo, int $cantidad = 1): void
    {
        $items = self::items();
        $items[$codigo] = max(1, ($items[$codigo] ?? 0) + $cantidad);
        self::guardar($items);
    }

    public static function establecer(string $codigo, int $cantidad): void
    {
        $items = self::items();
        if ($cantidad <= 0) {
            unset($items[$codigo]);
        } else {
            $items[$codigo] = $cantidad;
        }
        self::guardar($items);
    }

    public static function quitar(string $codigo): void
    {
        $items = self::items();
        unset($items[$codigo]);
        self::guardar($items);
    }

    public static function vaciar(): void
    {
        Session::forget(self::KEY);
    }

    /** Cantidad total de unidades en el carrito. */
    public static function cantidadTotal(): int
    {
        return array_sum(self::items());
    }

    /** Lineas con el producto cargado y subtotales en pesos (al dolar actual). */
    public static function lineas(): Collection
    {
        $items = self::items();
        if (empty($items)) {
            return collect();
        }

        $productos = Producto::whereIn('codigo', array_keys($items))->get()->keyBy('codigo');

        return collect($items)->map(function ($cant, $codigo) use ($productos) {
            $p = $productos->get($codigo);
            if (! $p) {
                return null;
            }
            return [
                'producto' => $p,
                'cantidad' => $cant,
                'subtotal' => $p->precioVigentePesos() * $cant,
            ];
        })->filter()->values();
    }

    /** Total (subtotal) del pedido en pesos, antes de cupón. */
    public static function total(): int
    {
        return (int) self::lineas()->sum('subtotal');
    }

    // --- Cupón aplicado (en sesión) ---

    public static function cuponCodigo(): ?string
    {
        return Session::get(self::CUPON);
    }

    public static function aplicarCupon(string $codigo): void
    {
        Session::put(self::CUPON, trim($codigo));
    }

    public static function quitarCupon(): void
    {
        Session::forget(self::CUPON);
    }

    /**
     * Resumen del pedido con el cupón aplicado (re-validado contra el subtotal
     * actual): subtotal, cupón, descuento, envío gratis y total final.
     */
    public static function resumen(): array
    {
        $subtotal = self::total();
        $cupon = null;
        $descuento = 0;
        $envioGratis = false;

        if ($cod = self::cuponCodigo()) {
            $c = \App\Models\Cupon::buscar($cod);
            if ($c && $c->aplica($subtotal)) {
                $cupon = $c;
                $descuento = $c->descuento($subtotal);
                $envioGratis = $c->envio_gratis;
            }
        }

        return [
            'subtotal'     => $subtotal,
            'cupon'        => $cupon,
            'descuento'    => $descuento,
            'envio_gratis' => $envioGratis,
            'total'        => max(0, $subtotal - $descuento),
        ];
    }

    private static function guardar(array $items): void
    {
        Session::put(self::KEY, $items);
    }
}

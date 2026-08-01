<?php

namespace App\Support;

use App\Models\CarritoItem;
use App\Models\Cliente;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

// Carrito de pedido. Con CLIENTE LOGUEADO vive en la base (tabla carrito_items,
// colgado de la cuenta): sobrevive a que caduque la sesión, a cerrar el navegador
// y al cambio de dispositivo. Como INVITADO vive en la sesión (hasta que se loguea:
// ahí se fusiona a su carrito guardado). La API es estática e idéntica para ambos
// backends, así que ningún punto de uso cambia. Solo lo vacía el cliente o el envío.
//
// VARIANTE: un mismo código puede tener varias líneas si el producto tiene selector
// (el vidrio genérico código 1: "iPhone 13", "Samsung A54"…). La identidad de la línea
// es (codigo, variante). variante vacía = producto normal (comportamiento de siempre).
class Carrito
{
    private const KEY = 'carrito';
    private const CUPON = 'carrito_cupon';
    private const SEP = "\x1F";   // separador código/variante en la clave de sesión

    /** ID del cliente logueado (guard web), o null si es invitado. */
    private static function clienteId(): ?int
    {
        return Auth::guard('web')->id();
    }

    /** Clave de línea para la sesión: código solo, o código+variante si la hay. */
    private static function clave(string $codigo, string $variante): string
    {
        return $variante === '' ? $codigo : $codigo . self::SEP . $variante;
    }

    /** Parte una clave de sesión en [codigo, variante] (variante '' si no tiene). */
    private static function partir(string $clave): array
    {
        return array_pad(explode(self::SEP, $clave, 2), 2, '');
    }

    /**
     * Fusión PEREZOSA: si hay cliente logueado y quedó un carrito en la sesión (lo
     * armó como invitado antes de entrar), lo vuelca a la base una sola vez y limpia
     * la sesión. Se llama al inicio de cada operación, así cubre login, registro y
     * el actingAs de los tests sin depender del evento Login.
     */
    private static function sincronizar(): void
    {
        $cid = self::clienteId();
        if ($cid === null) {
            return;
        }

        $items = Session::get(self::KEY, []);
        $cupon = Session::get(self::CUPON);
        if (empty($items) && $cupon === null) {
            return;
        }

        foreach ($items as $clave => $cant) {
            [$codigo, $variante] = self::partir((string) $clave);
            self::sumarEnDb($cid, $codigo, (int) $cant, $variante);
        }
        if ($cupon !== null && ! Cliente::whereKey($cid)->value('carrito_cupon')) {
            Cliente::whereKey($cid)->update(['carrito_cupon' => $cupon]);
        }

        Session::forget(self::KEY);
        Session::forget(self::CUPON);
    }

    /**
     * Unidades por CÓDIGO (agrega las variantes del mismo código). Uso interno para el
     * contador; para editar una línea puntual usar cantidad()/lineas() con su variante.
     *
     * @return array<string,int> codigo => cantidad
     */
    public static function items(): array
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            return CarritoItem::where('cliente_id', $cid)->get()
                ->groupBy('codigo')
                ->map(fn ($g) => (int) $g->sum('cantidad'))
                ->all();
        }

        $out = [];
        foreach (Session::get(self::KEY, []) as $clave => $cant) {
            [$codigo] = self::partir((string) $clave);
            $out[$codigo] = ($out[$codigo] ?? 0) + (int) $cant;
        }

        return $out;
    }

    /** Cantidad de una línea puntual (código+variante). */
    public static function cantidad(string $codigo, string $variante = ''): int
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            return (int) CarritoItem::where('cliente_id', $cid)
                ->where('codigo', $codigo)->where('variante', $variante)
                ->value('cantidad');
        }

        return (int) (Session::get(self::KEY, [])[self::clave($codigo, $variante)] ?? 0);
    }

    public static function agregar(string $codigo, int $cantidad = 1, string $variante = ''): void
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            self::sumarEnDb($cid, $codigo, $cantidad, $variante);

            return;
        }

        $items = Session::get(self::KEY, []);
        $clave = self::clave($codigo, $variante);
        $items[$clave] = max(1, ($items[$clave] ?? 0) + $cantidad);
        Session::put(self::KEY, $items);
    }

    public static function establecer(string $codigo, int $cantidad, string $variante = ''): void
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            if ($cantidad <= 0) {
                CarritoItem::where('cliente_id', $cid)
                    ->where('codigo', $codigo)->where('variante', $variante)->delete();
            } else {
                $fila = CarritoItem::firstOrNew(['cliente_id' => $cid, 'codigo' => $codigo, 'variante' => $variante]);
                $fila->cantidad = $cantidad;
                $fila->precio_ref ??= self::precioActual($codigo);
                $fila->save();
            }

            return;
        }

        $items = Session::get(self::KEY, []);
        $clave = self::clave($codigo, $variante);
        if ($cantidad <= 0) {
            unset($items[$clave]);
        } else {
            $items[$clave] = $cantidad;
        }
        Session::put(self::KEY, $items);
    }

    public static function quitar(string $codigo, string $variante = ''): void
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            CarritoItem::where('cliente_id', $cid)
                ->where('codigo', $codigo)->where('variante', $variante)->delete();

            return;
        }

        $items = Session::get(self::KEY, []);
        unset($items[self::clave($codigo, $variante)]);
        Session::put(self::KEY, $items);
    }

    public static function vaciar(): void
    {
        if (($cid = self::clienteId()) !== null) {
            CarritoItem::where('cliente_id', $cid)->delete();
            Cliente::whereKey($cid)->update(['carrito_cupon' => null]);
        }

        Session::forget(self::KEY);
        Session::forget(self::CUPON);
    }

    /** Cantidad total de unidades en el carrito. */
    public static function cantidadTotal(): int
    {
        return array_sum(self::items());
    }

    /**
     * Líneas con el producto cargado y subtotales en pesos (al dólar actual). Cada
     * línea trae su 'key' (código+variante, para los botones del carrito), la 'variante'
     * (modelo elegido, si hay) y AVISOS (sin_stock, precio_cambiado, precio_anterior):
     * informan si el artículo dejó de estar disponible o le cambió el precio de lista
     * mientras el carrito esperaba, SIN tocar ni quitar nada (lo decide el cliente).
     */
    public static function lineas(): Collection
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            $filas = CarritoItem::where('cliente_id', $cid)->get()->map(fn ($f) => [
                'codigo'     => (string) $f->codigo,
                'variante'   => (string) $f->variante,
                'cantidad'   => (int) $f->cantidad,
                'precio_ref' => $f->precio_ref,
            ]);
        } else {
            $filas = collect(Session::get(self::KEY, []))->map(function ($cant, $clave) {
                [$codigo, $variante] = self::partir((string) $clave);

                return ['codigo' => $codigo, 'variante' => $variante, 'cantidad' => (int) $cant, 'precio_ref' => null];
            })->values();
        }

        if ($filas->isEmpty()) {
            return collect();
        }

        $productos = Producto::whereIn('codigo', $filas->pluck('codigo')->unique()->all())->get()->keyBy('codigo');

        return $filas->map(function ($fila) use ($productos) {
            $p = $productos->get($fila['codigo']);
            if (! $p) {
                return null;
            }
            $precioActual = $p->precioVigentePesos();
            $precioRef = $fila['precio_ref'];

            return [
                'key'             => self::clave($fila['codigo'], $fila['variante']),
                'producto'        => $p,
                'variante'        => $fila['variante'],
                'cantidad'        => $fila['cantidad'],
                'subtotal'        => $precioActual * $fila['cantidad'],
                // Avisos (no tocan nada): el cliente decide.
                'sin_stock'       => ! $p->estaPublicable(),
                'precio_cambiado' => $precioRef !== null && (int) $precioRef !== $precioActual,
                'precio_anterior' => $precioRef !== null ? (int) $precioRef : null,
            ];
        })->filter()->values();
    }

    /** Total (subtotal) del pedido en pesos, antes de cupón. */
    public static function total(): int
    {
        return (int) self::lineas()->sum('subtotal');
    }

    // --- Cupón aplicado (DB si logueado, sesión si invitado) ---

    public static function cuponCodigo(): ?string
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            return Cliente::whereKey($cid)->value('carrito_cupon');
        }

        return Session::get(self::CUPON);
    }

    public static function aplicarCupon(string $codigo): void
    {
        self::sincronizar();

        if (($cid = self::clienteId()) !== null) {
            Cliente::whereKey($cid)->update(['carrito_cupon' => trim($codigo)]);

            return;
        }

        Session::put(self::CUPON, trim($codigo));
    }

    public static function quitarCupon(): void
    {
        if (($cid = self::clienteId()) !== null) {
            Cliente::whereKey($cid)->update(['carrito_cupon' => null]);
        }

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

    /** Suma cantidad a una línea del carrito en DB (crea si no existe, con el precio de lista actual). */
    private static function sumarEnDb(int $cid, string $codigo, int $cantidad, string $variante = ''): void
    {
        $fila = CarritoItem::firstOrNew(['cliente_id' => $cid, 'codigo' => $codigo, 'variante' => $variante]);
        $fila->cantidad = max(1, (int) ($fila->cantidad ?? 0) + $cantidad);
        $fila->precio_ref ??= self::precioActual($codigo);
        $fila->save();
    }

    /** Precio de lista vigente (pesos) de un producto, o null si no existe. */
    private static function precioActual(string $codigo): ?int
    {
        return Producto::where('codigo', $codigo)->first()?->precioVigentePesos();
    }
}

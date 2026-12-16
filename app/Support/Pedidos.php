<?php

namespace App\Support;

use App\Exceptions\StockInsuficiente;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Pedido;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Confirma el carrito en un Pedido persistente (Fase C). Congela el precio y el
// dólar del momento: una "solicitud sujeta a confirmación", la web NO toca Tango.
class Pedidos
{
    /**
     * Crea el pedido desde el carrito de sesión del cliente y vacía el carrito.
     *
     * Con las RESERVAS activas: reserva el stock de cada renglón de forma ATÓMICA al enviar
     * (el primero que llega se lo queda); si a alguno no le alcanza, NO se crea el pedido y se
     * lanza StockInsuficiente con los nombres agotados. Además exige la aceptación del cartel
     * de condiciones (defensa: la UI ya lo valida).
     *
     * @throws StockInsuficiente
     */
    /** ¿Un pedido de este total (IVA incluido) exige identificar al comprador ante ARCA? */
    public static function requiereDni(int $total): bool
    {
        $umbral = (int) config('arca.monto_identificacion');

        return $umbral > 0 && $total >= $umbral;
    }

    /** DNI válido (7 u 8 dígitos) o null. Acepta puntos/espacios. */
    public static function normalizarDni(string $dni): ?string
    {
        $d = preg_replace('/\D/', '', $dni);

        return preg_match('/^\d{7,8}$/', $d) ? $d : null;
    }

    public static function confirmar(Cliente $cliente, string $metodoPago = 'transferencia', string $nota = '', bool $aceptaCondiciones = false, array $envio = []): ?Pedido
    {
        $lineas = Carrito::lineas();
        if ($lineas->isEmpty()) {
            return null;
        }

        // Envío (retail): método validado contra los habilitados; el costo se
        // calcula ACÁ (no confiar en el front) y se congela en el pedido.
        $envioMetodo = Envios::esValido($envio['metodo'] ?? '') ? $envio['metodo'] : 'retiro';
        $envioDireccion = mb_substr(trim($envio['direccion'] ?? ''), 0, 255) ?: null;
        $envioCp = mb_substr(trim($envio['cp'] ?? ''), 0, 10) ?: null;
        // DNI del comprador (solo dígitos). Obligatorio desde el monto de identificación de ARCA.
        $dni = self::normalizarDni($envio['dni'] ?? '');
        if (Envios::requiereDireccion($envioMetodo) && $envioDireccion === null) {
            $envioMetodo = 'retiro';   // sin dirección no hay entrega (la UI ya lo exige)
        }

        $reservasOn = Reservas::activo();

        // Con reservas activas, el cliente DEBE aceptar las condiciones (no confiar solo en el front).
        if ($reservasOn && ! $aceptaCondiciones) {
            return null;
        }

        // Método de pago: validado contra los permitidos (cuenta corriente solo si el cliente la tiene).
        $metodoPago = array_key_exists($metodoPago, Pedido::METODOS_PAGO)
            && ($metodoPago !== 'cuenta_corriente' || $cliente->tieneCuentaCorriente())
            ? $metodoPago : 'transferencia';
        $nota = trim($nota) !== '' ? mb_substr(trim($nota), 0, 1000) : null;

        $dolar = Dolar::venta();
        $resumen = Carrito::resumen();   // cupón ya validado contra el subtotal

        // Versión del texto de condiciones aceptado (respaldo: si cambian el texto, cambia el hash).
        $condVersion = $reservasOn ? substr(md5((string) Ajustes::get('condiciones_texto', '')), 0, 12) : null;

        // Candado anti-doble-click: si ya hay una confirmación en curso para este
        // cliente (doble click / doble request), no creamos un segundo pedido.
        $lock = Cache::lock("pedido-confirmar-{$cliente->id}", 10);
        if (! $lock->get()) {
            return null;
        }

        // Candado GLOBAL breve para serializar la ASIGNACIÓN del número correlativo
        // entre clientes DISTINTOS: proximoNumero() usa max(id)+1, así que dos
        // confirmaciones en el mismo instante tomarían el mismo número y el índice
        // unique reventaría la 2ª con un 500 (el cliente perdería el pedido). El
        // candado por-cliente de arriba NO cubre este caso. Con el tráfico del
        // piloto la espera es imperceptible. (A gran escala: pasar a nº derivado del id.)
        $lockNumero = Cache::lock('pedido-proximo-numero', 15);
        try {
            $lockNumero->block(10);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            $lock->release();
            return null;
        }

        try {
            $pedido = DB::transaction(function () use ($cliente, $lineas, $dolar, $resumen, $metodoPago, $nota, $reservasOn, $condVersion, $envioMetodo, $envioDireccion, $envioCp, $dni) {
                // Reserva ATÓMICA del stock al ENVIAR (el lock de fila serializa a los clientes
                // concurrentes: gana el rápido). Orden por código → sin deadlocks entre pedidos
                // que comparten artículos. Si a algún renglón no le alcanza, abortamos el pedido
                // entero (rollback revierte las reservas ya hechas) e informamos qué se agotó.
                if ($reservasOn) {
                    $agotados = [];
                    foreach ($lineas->sortBy(fn ($l) => $l['producto']->codigo) as $l) {
                        if (! $l['producto']->reservar((int) $l['cantidad'])) {
                            $agotados[] = $l['producto']->nombreCompleto();
                        }
                    }
                    if ($agotados !== []) {
                        throw new StockInsuficiente($agotados);
                    }
                }

                // Cupón: consumir el uso de forma ATÓMICA y condicional ANTES de armar el
                // pedido. Si justo se agotó (carrera entre validar y confirmar), seguimos
                // SIN cupón en vez de fallar el pedido o pasar el usos_max.
                $cupon = $resumen['cupon'];
                if ($cupon) {
                    $afectadas = Cupon::where('id', $cupon->id)
                        ->where(fn ($q) => $q->whereNull('usos_max')->orWhereColumn('usos', '<', 'usos_max'))
                        ->increment('usos');
                    if ($afectadas === 0) {
                        $cupon = null;   // se agotó: el pedido va sin descuento
                    }
                }
                $descuento = $cupon ? (int) $resumen['descuento'] : 0;

                $pedido = Pedido::create([
                    'numero'       => Pedido::proximoNumero(),
                    'cliente_id'   => $cliente->id,
                    'cod_client'   => $cliente->cod_client,
                    'razon_social' => $cliente->razon_social,
                    'localidad'    => $cliente->localidad,
                    'dolar'        => $dolar,
                    'total'        => 0,
                    'unidades'     => 0,
                    'estado'       => 'en_espera',
                    'metodo_pago'  => $metodoPago,
                    'nota'         => $nota,
                    'condiciones_aceptadas_at' => $reservasOn ? now() : null,
                    'condiciones_version'      => $condVersion,
                ]);

                $total = 0;
                $unidades = 0;
                foreach ($lineas as $l) {
                    $p = $l['producto'];
                    $cant = (int) $l['cantidad'];
                    $precio = $p->precioVigentePesos($dolar);   // congelado a este dólar (oferta si aplica)
                    $subtotal = $precio * $cant;

                    $pedido->lineas()->create([
                        // Se congela el código de FACTURACIÓN (normalmente el propio; para el
                        // celeste de un bumper, el del azul) → Excel/Tango facturan bien, el
                        // pedido igual guarda color/descrip. del color real elegido.
                        'codigo'       => $p->codigoFactura(),
                        'variante'     => $l['variante'] ?? '',
                        // Código del PRODUCTO real reservado (para liberar simétrico el hold).
                        // web_only no reservan → queda null y no se libera.
                        'codigo_stock' => ($reservasOn && ! $p->web_only) ? $p->codigo : null,
                        'descripcion'  => $p->descripcion,       // crudo, espeja el GENERADOR
                        'rubro'        => $p->rubro,
                        'color'        => $p->color,
                        'cantidad'     => $cant,
                        'precio_usd'   => $p->precioVigenteUsd(),
                        'precio_pesos' => $precio,
                        'subtotal'     => $subtotal,
                        'iva_porcentaje' => $p->iva_porcentaje ?? 21,   // alícuota de Tango, para la factura ARCA
                    ]);
                    $total += $subtotal;
                    $unidades += $cant;
                }

                // Costo del envío: sobre el subtotal SIN descuento (criterio simple v1)
                // y con el envío gratis del cupón si corresponde.
                $cuponEnvioGratis = $cupon ? (bool) $resumen['envio_gratis'] : false;
                $envioCosto = Envios::costo($envioMetodo, $total, $cuponEnvioGratis);

                // ARCA: desde el monto de identificación la factura lleva el DNI. Se valida ACÁ
                // (con el total real congelado) y no solo en el front; la excepción revierte todo.
                if ($dni === null && self::requiereDni(max(0, $total - $descuento) + $envioCosto)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'dni' => 'Para compras de este monto necesitamos tu DNI para la factura.',
                    ]);
                }

                $pedido->update([
                    'total'                 => max(0, $total - $descuento) + $envioCosto,
                    'unidades'              => $unidades,
                    'cupon_codigo'          => $cupon?->codigo,
                    'descuento'             => $descuento,
                    'descuento_porcentaje'  => $cupon ? (float) $cupon->porcentaje : 0,   // se escribe como PORC_DESC en Tango
                    'envio_gratis'          => $cuponEnvioGratis,
                    'envio_metodo'          => $envioMetodo,
                    'envio_costo'           => $envioCosto,
                    'envio_direccion'       => $envioDireccion,
                    'envio_cp'              => $envioCp,
                    'dni'                   => $dni,
                ]);

                Carrito::vaciar();
                Carrito::quitarCupon();

                return $pedido;
            });
        } finally {
            $lockNumero->release();
            $lock->release();
        }

        // Aviso al equipo (email/Telegram). Va FUERA de la transacción y es tolerante
        // a fallos: si un canal no está configurado o falla, el pedido igual queda hecho.
        AvisoPedido::nuevo($pedido);

        return $pedido;
    }
}

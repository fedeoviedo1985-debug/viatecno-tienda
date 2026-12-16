<?php

namespace App\Support\Arca;

use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Factura electrónica de los pedidos web (Factura B a consumidor final).
 *
 * Flujo: el pedido pasa a PAGADO -> crearParaPedido() deja la factura "pendiente" con los
 * importes ya calculados -> el comando `arca:emitir` (cada minuto) pide el CAE con emitir().
 * La venta NUNCA se bloquea por la factura: si ARCA falla, queda en "error" y se reintenta.
 *
 * Anti-duplicado: el número se RESERVA en la base antes de pedir el CAE. Si la respuesta se
 * pierde (corte de red), el próximo intento CONSULTA ese número en ARCA y, si existe con el
 * mismo importe, adopta su CAE en vez de emitir otra factura.
 */
class Facturador
{
    /** Id de alícuota de WSFE por porcentaje. */
    public const ALICUOTAS = ['0' => 3, '2.5' => 9, '5' => 8, '10.5' => 4, '21' => 5, '27' => 6];

    public static function habilitado(): bool
    {
        return (bool) config('arca.habilitado') && config('arca.cuit') && (int) config('arca.pto_vta') > 0;
    }

    /** Crea (una sola vez) la factura pendiente de un pedido pagado. null si no corresponde. */
    public static function crearParaPedido(Pedido $pedido): ?Factura
    {
        if (! self::habilitado() || ! $pedido->pagado_at || (int) $pedido->total <= 0) {
            return null;
        }

        $entorno = (string) config('arca.entorno');
        $existente = Factura::where('pedido_id', $pedido->id)
            ->where('tipo_cbte', Factura::FACTURA_B)->where('entorno', $entorno)->first();
        if ($existente) {
            return $existente;
        }

        $imp = self::importes($pedido);

        return Factura::create([
            'pedido_id'   => $pedido->id,
            'entorno'     => $entorno,
            'tipo_cbte'   => Factura::FACTURA_B,
            'pto_vta'     => (int) config('arca.pto_vta'),
            // Consumidor final: anónimo (99/0) salvo que el pedido traiga DNI (obligatorio desde
            // config arca.monto_identificacion; se pide en el checkout).
            'doc_tipo'    => $pedido->dni ? 96 : 99,
            'doc_nro'     => $pedido->dni ?: '0',
            'condicion_iva_receptor' => 5,
            'imp_total'   => $imp['total'],
            'imp_neto'    => $imp['neto'],
            'imp_iva'     => $imp['iva'],
            'iva_detalle' => $imp['detalle'],
            'estado'      => 'pendiente',
        ]);
    }

    /**
     * Importes del comprobante con el IVA discriminado por alícuota. Los precios web son
     * IVA INCLUIDO: por cada alícuota se separa neto = total / (1 + t). El descuento del cupón
     * se prorratea por importe entre las alícuotas; el envío va al 21%.
     *
     * @return array{total: float, neto: float, iva: float, detalle: array<int, array>}
     */
    public static function importes(Pedido $pedido): array
    {
        $pedido->loadMissing('lineas');

        // Total IVA incluido de los artículos, agrupado por alícuota.
        $porAlicuota = [];
        foreach ($pedido->lineas as $l) {
            $t = self::alicuotaDe($l);
            $porAlicuota[$t] = ($porAlicuota[$t] ?? 0) + (int) $l->subtotal;
        }
        $articulos = array_sum($porAlicuota);

        // Prorrateo del descuento (al centavo; el resto va a la última alícuota).
        $descuento = min((int) $pedido->descuento, $articulos);
        if ($descuento > 0 && $articulos > 0) {
            arsort($porAlicuota);
            $restante = (float) $descuento;
            $claves = array_keys($porAlicuota);
            foreach ($claves as $i => $t) {
                $parte = $i === count($claves) - 1
                    ? $restante
                    : round($descuento * $porAlicuota[$t] / $articulos, 2);
                $porAlicuota[$t] = round($porAlicuota[$t] - $parte, 2);
                $restante = round($restante - $parte, 2);
            }
        }

        if ((int) $pedido->envio_costo > 0) {
            $porAlicuota['21'] = ($porAlicuota['21'] ?? 0) + (int) $pedido->envio_costo;
        }

        $detalle = [];
        $neto = 0.0;
        $iva = 0.0;
        $total = 0.0;
        ksort($porAlicuota, SORT_NUMERIC);
        foreach ($porAlicuota as $t => $tot) {
            if ($tot <= 0) {
                continue;
            }
            $base = round($tot / (1 + ((float) $t) / 100), 2);
            $importe = round($tot - $base, 2);
            $detalle[] = ['id' => self::ALICUOTAS[(string) $t], 'alicuota' => (float) $t, 'base' => $base, 'importe' => $importe];
            $neto += $base;
            $iva += $importe;
            $total += $tot;
        }

        $total = round($total, 2);
        if (abs($total - (float) $pedido->total) > 0.009) {
            // Nunca facturar un importe distinto del cobrado: que lo revise una persona.
            throw new \UnexpectedValueException("Pedido {$pedido->numero}: el total facturable ({$total}) no coincide con el cobrado ({$pedido->total}).");
        }

        return ['total' => $total, 'neto' => round($neto, 2), 'iva' => round($iva, 2), 'detalle' => $detalle];
    }

    /** Alícuota congelada en el renglón; si es un pedido viejo, la actual del producto; si no, 21. */
    private static function alicuotaDe($linea): string
    {
        $t = $linea->iva_porcentaje;
        if ($t === null) {
            $t = Producto::where('codigo', $linea->codigo_stock ?: $linea->codigo)->value('iva_porcentaje') ?? 21;
        }
        $t = rtrim(rtrim(number_format((float) $t, 2, '.', ''), '0'), '.');

        if (! isset(self::ALICUOTAS[$t])) {
            throw new \UnexpectedValueException("Alícuota de IVA desconocida: {$t}%.");
        }

        return $t;
    }

    /** Pide el CAE de una factura pendiente o con error. Devuelve la factura actualizada. */
    public static function emitir(Factura $factura, ?ClienteWsfe $ws = null): Factura
    {
        if ($factura->emitida()) {
            return $factura;
        }
        $ws ??= app(ClienteWsfe::class);

        // Un solo emisor a la vez por punto de venta: la numeración es correlativa.
        $lock = Cache::lock('arca-emision-' . $factura->pto_vta, 120);
        $lock->block(60);
        try {
            $factura->refresh();
            if ($factura->emitida()) {
                return $factura;
            }

            // 1) Recuperación: hubo un intento cuyo resultado no supimos.
            if ($factura->numero) {
                $previo = $ws->consultar($factura->pto_vta, $factura->tipo_cbte, $factura->numero);
                if ($previo && abs($previo['imp_total'] - (float) $factura->imp_total) < 0.01) {
                    return self::marcarEmitida($factura, $previo['cae'], $previo['cae_vto'], null);
                }
                $factura->update(['numero' => null]);
            }

            // 2) Emisión: reservar el número y pedir el CAE.
            $numero = $ws->ultimoAutorizado($factura->pto_vta, $factura->tipo_cbte) + 1;
            $factura->update(['numero' => $numero, 'fecha' => today()]);

            $r = $ws->solicitarCae(
                ['PtoVta' => $factura->pto_vta, 'CbteTipo' => $factura->tipo_cbte],
                self::detalle($factura->refresh())
            );

            if ($r['resultado'] === 'A' && $r['cae']) {
                return self::marcarEmitida($factura, $r['cae'], $r['cae_vto'], $r['errores'] ? implode(' | ', $r['errores']) : null);
            }

            // Rechazo de ARCA (datos): no se reintenta solo; el número no se consumió.
            $factura->update([
                'estado' => 'rechazada', 'numero' => null, 'intentos' => $factura->intentos + 1,
                'ultimo_error' => implode(' | ', $r['errores']) ?: 'Rechazada sin detalle',
            ]);
            Log::error('ARCA rechazó la factura', ['factura' => $factura->id, 'errores' => $r['errores']]);
        } catch (ArcaException $e) {
            // Falla técnica: queda en error y conserva el número reservado para la recuperación.
            $factura->update(['estado' => 'error', 'intentos' => $factura->intentos + 1, 'ultimo_error' => $e->getMessage()]);
            Log::warning('ARCA: factura con error técnico', ['factura' => $factura->id, 'error' => $e->getMessage()]);
        } finally {
            $lock->release();
        }

        return $factura->refresh();
    }

    /** FECAEDetRequest del comprobante. */
    public static function detalle(Factura $f): array
    {
        $iva = array_map(fn ($d) => ['Id' => $d['id'], 'BaseImp' => $d['base'], 'Importe' => $d['importe']], $f->iva_detalle);

        return [
            'Concepto'   => 1,                     // productos
            'DocTipo'    => $f->doc_tipo,
            'DocNro'     => (float) $f->doc_nro,
            'CbteDesde'  => $f->numero,
            'CbteHasta'  => $f->numero,
            'CbteFch'    => $f->fecha->format('Ymd'),
            'ImpTotal'   => (float) $f->imp_total,
            'ImpTotConc' => 0,
            'ImpNeto'    => (float) $f->imp_neto,
            'ImpOpEx'    => 0,
            'ImpTrib'    => 0,
            'ImpIVA'     => (float) $f->imp_iva,
            'MonId'      => 'PES',
            'MonCotiz'   => 1,
            'CondicionIVAReceptorId' => $f->condicion_iva_receptor,
            'Iva'        => ['AlicIva' => $iva],
        ];
    }

    private static function marcarEmitida(Factura $f, string $cae, string $vto, ?string $obs): Factura
    {
        $f->update([
            'estado' => 'emitida', 'cae' => $cae,
            'cae_vto' => Carbon::createFromFormat('Ymd', $vto)->startOfDay(),
            'emitida_at' => now(), 'ultimo_error' => $obs,
        ]);

        return $f->refresh();
    }
}

<?php

namespace App\Support;

use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Mercado Pago — Checkout Pro por API HTTP directa (2 endpoints: crear
 * preferencia y consultar pago). Se usa el cliente HTTP de Laravel y no el SDK
 * para poder testear con Http::fake. Credenciales: panel /gestion/contenido
 * (grupo Pagos), NUNCA en código.
 *
 * Reglas (skill comercio-argentina):
 *  - X-Idempotency-Key al crear la preferencia (sin cobros duplicados).
 *  - El webhook se VERIFICA (x-signature HMAC) y se RE-consulta el pago a la
 *    API: jamás confiar en el body del webhook.
 *  - `pagado_at` se escribe solo con status === approved.
 */
class MercadoPago
{
    private const API = 'https://api.mercadopago.com';

    /** ¿Checkout online habilitado? (toggle del panel + credencial cargada) */
    public static function habilitado(): bool
    {
        return Ajustes::bool('modulo_mercadopago', false)
            && trim((string) Ajustes::get('mercadopago_access_token', '')) !== '';
    }

    /**
     * Crea la preferencia de Checkout Pro para un pedido y guarda su id.
     * Devuelve la URL de pago (init_point) o null si falló (el pedido queda
     * creado igual: el pago se puede reintentar desde Mis pedidos).
     */
    public static function crearPreferencia(Pedido $pedido): ?string
    {
        // Reuso: si ya hay preferencia creada para este pedido, no crear otra.
        if ($pedido->mp_preference_id && $pedido->mp_init_point) {
            return $pedido->mp_init_point;
        }

        // Datos del comprador → MP los pre-carga en el checkout. Reduce fricción
        // (el cliente no re-tipea todo) y evita el botón de pagar deshabilitado
        // por datos obligatorios faltantes.
        $payer = [];
        if ($cliente = $pedido->cliente) {
            $nombre = trim((string) $cliente->razon_social);
            if ($nombre !== '') {
                $partes = preg_split('/\s+/', $nombre, 2);
                $payer['name'] = $partes[0];
                if (isset($partes[1]) && $partes[1] !== '') {
                    $payer['surname'] = $partes[1];
                }
            }
            if (($email = trim((string) $cliente->email)) !== '') {
                $payer['email'] = $email;
            }
            $cuit = preg_replace('/\D/', '', (string) $cliente->cuit);
            if (strlen($cuit) === 11) {
                $payer['identification'] = ['type' => 'CUIT', 'number' => $cuit];
            }
        }

        try {
            $r = Http::withToken((string) Ajustes::get('mercadopago_access_token', ''))
                ->withHeaders(['X-Idempotency-Key' => 'pedido-' . $pedido->numero])
                ->timeout(15)
                ->post(self::API . '/checkout/preferences', [
                    'items' => [[
                        'id'          => $pedido->numero,
                        'title'       => 'Pedido ' . $pedido->numero . ' — Via Tecno',
                        'quantity'    => 1,
                        'unit_price'  => (float) $pedido->total,
                        'currency_id' => 'ARS',
                    ]],
                    'external_reference' => $pedido->numero,
                    'back_urls' => [
                        'success' => route('pedido.mp.retorno', ['pedido' => $pedido->id, 'resultado' => 'success']),
                        'pending' => route('pedido.mp.retorno', ['pedido' => $pedido->id, 'resultado' => 'pending']),
                        'failure' => route('pedido.mp.retorno', ['pedido' => $pedido->id, 'resultado' => 'failure']),
                    ],
                    'auto_return'      => 'approved',
                    // NO seteamos notification_url: al hacerlo, MP manda el IPN viejo
                    // (?topic=payment&id=X) cuya x-signature NO valida con el manifest
                    // estándar. Sin notification_url, MP usa el Webhook del panel
                    // (?type=payment&data.id=X), que sí trae firma validable.
                    'statement_descriptor' => 'VIA TECNO',
                    'payer' => $payer,
                ]);
        } catch (\Throwable $e) {
            Log::warning('MP crearPreferencia: excepción', ['pedido' => $pedido->numero, 'error' => $e->getMessage()]);
            return null;
        }

        if (! $r->successful() || ! $r->json('id')) {
            Log::warning('MP crearPreferencia: respuesta no OK', ['pedido' => $pedido->numero, 'status' => $r->status(), 'body' => mb_substr($r->body(), 0, 500)]);
            return null;
        }

        // Sandbox vs producción: MP devuelve ambos init_point.
        $initPoint = Ajustes::bool('mercadopago_produccion', false)
            ? (string) $r->json('init_point')
            : (string) ($r->json('sandbox_init_point') ?: $r->json('init_point'));

        $pedido->forceFill([
            'mp_preference_id' => (string) $r->json('id'),
            'mp_init_point'    => $initPoint,
        ])->save();

        return $initPoint ?: null;
    }

    /** Re-consulta un pago a la API (fuente de verdad; el webhook solo avisa el id). */
    public static function consultarPago(string $paymentId): ?array
    {
        try {
            $r = Http::withToken((string) Ajustes::get('mercadopago_access_token', ''))
                ->timeout(15)
                ->get(self::API . '/v1/payments/' . $paymentId);
        } catch (\Throwable) {
            return null;
        }

        return $r->successful() ? $r->json() : null;
    }

    /**
     * Verifica la firma x-signature del webhook (HMAC-SHA256 del manifest
     * "id:{data.id};request-id:{x-request-id};ts:{ts};" con el secret del panel).
     * Sin secret configurado NO se acepta nada (fail-closed).
     */
    public static function firmaValida(Request $request): bool
    {
        $secret = trim((string) Ajustes::get('mercadopago_webhook_secret', ''));
        if ($secret === '') {
            return false;
        }

        $firma = (string) $request->header('x-signature', '');
        if (! preg_match('/ts=([^,]+)/', $firma, $ts) || ! preg_match('/v1=([a-f0-9]+)/', $firma, $v1)) {
            return false;
        }

        // MP manda el id del recurso como query param `data.id` (PHP lo recibe como
        // `data_id`); en notificaciones legacy (merchant_order) puede venir como `id`.
        $dataId = (string) ($request->query('data_id')
            ?? $request->query('id')
            ?? $request->input('data.id', ''));
        // MP exige el data.id en minúsculas si es alfanumérico.
        $manifest = 'id:' . mb_strtolower($dataId) . ';request-id:' . (string) $request->header('x-request-id', '') . ';ts:' . $ts[1] . ';';

        $ok = hash_equals(hash_hmac('sha256', $manifest, $secret), $v1[1]);

        if (! $ok) {
            // Diagnóstico NO sensible: solo si el manifest se armó bien (data.id presente,
            // qué params llegaron). NUNCA loguear el HMAC calculado/recibido ni el manifest
            // completo: sería un oráculo para forjar firmas válidas.
            \Illuminate\Support\Facades\Log::warning('MP firma no coincide', [
                'data_id_presente' => $dataId !== '',
                'query_keys'       => array_keys($request->query()),
                'ts'               => $ts[1],
                'tiene_request_id' => $request->hasHeader('x-request-id'),
            ]);
        }

        return $ok;
    }
}

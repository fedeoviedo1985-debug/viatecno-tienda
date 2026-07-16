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
                    'notification_url' => route('webhooks.mercadopago'),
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

        // MP manda el id del recurso como `data.id` (PHP lo recibe como `data_id`)
        // en el webhook nuevo, o como `id` en el IPN (topic/id), y no es consistente
        // en si lo pasa en minúscula. Probamos ambas variantes: cualquier
        // coincidencia = firma auténtica (requiere el secret → fail-closed).
        $dataId = (string) ($request->query('data_id')
            ?? $request->query('id')
            ?? $request->input('data.id', ''));
        $reqId = (string) $request->header('x-request-id', '');
        $tsRaw = $ts[1];

        // Un id vacío nunca puede validar: la firma tiene que atar un recurso concreto.
        if ($dataId === '') {
            return false;
        }

        // Anti-replay: la firma no puede ser vieja. MP firma cada entrega (incluidos
        // los reintentos) con un ts fresco, así que una ventana amplia no rechaza
        // reintentos legítimos pero acota el replay de una firma capturada.
        $tsSeg = (int) $tsRaw;
        if ($tsSeg > 1_000_000_000_000) {
            $tsSeg = intdiv($tsSeg, 1000);   // MP a veces manda milisegundos
        }
        if ($tsSeg <= 0 || abs(time() - $tsSeg) > 900) {
            \Illuminate\Support\Facades\Log::warning('MP firma: ts fuera de ventana (posible replay o reloj)', ['edad_seg' => $tsSeg > 0 ? time() - $tsSeg : null]);
            return false;
        }

        // NO incluimos una variante sin id: aceptaría firmas que no atan el pago.
        $manifests = [
            'id:' . mb_strtolower($dataId) . ';request-id:' . $reqId . ';ts:' . $tsRaw . ';',
            'id:' . $dataId . ';request-id:' . $reqId . ';ts:' . $tsRaw . ';',
        ];
        foreach ($manifests as $m) {
            if (hash_equals(hash_hmac('sha256', $m, $secret), $v1[1])) {
                return true;
            }
        }

        // Diagnóstico NO sensible: probamos manifests candidatos y logueamos SOLO la
        // etiqueta del que coincidiría (nunca el HMAC ni el manifest → no es oráculo:
        // saber "coincide el candidato C" no permite forjar nada sin el secret). Sirve
        // para descubrir cómo firma MP el IPN viejo (id/topic) y fijarlo con seguridad.
        $candidatos = [
            'A_id_lower'     => 'id:' . mb_strtolower($dataId) . ';request-id:' . $reqId . ';ts:' . $tsRaw . ';',
            'B_id_raw'       => 'id:' . $dataId . ';request-id:' . $reqId . ';ts:' . $tsRaw . ';',
            'C_sin_id'       => 'request-id:' . $reqId . ';ts:' . $tsRaw . ';',
            'D_sin_reqid'    => 'id:' . mb_strtolower($dataId) . ';ts:' . $tsRaw . ';',
            'E_topic_id'     => 'topic:' . $request->query('topic') . ';id:' . $dataId . ';request-id:' . $reqId . ';ts:' . $tsRaw . ';',
        ];
        $coincide = 'ninguno';
        foreach ($candidatos as $lbl => $m) {
            if (hash_equals(hash_hmac('sha256', $m, $secret), $v1[1])) {
                $coincide = $lbl;
                break;
            }
        }
        \Illuminate\Support\Facades\Log::warning('MP firma no coincide', [
            'candidato_ok' => $coincide,
            'query_keys'   => array_keys($request->query()),
            'topic'        => (string) $request->query('topic'),
            'type'         => (string) $request->query('type'),
            'tiene_reqid'  => $reqId !== '',
        ]);

        return false;
    }
}

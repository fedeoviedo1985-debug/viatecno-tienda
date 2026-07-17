<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Support\MercadoPago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Webhook de pagos de Mercado Pago.
 *
 * SEGURIDAD — modelo "verificar por callback": MP entrega los pagos reales por su IPN
 * viejo (?id=X&topic=payment), cuya x-signature NO se valida con el método estándar
 * (solo el formato moderno data.id/type valida, y MP no lo usa para los pagos reales
 * de esta cuenta). Por eso la firma NO es la barrera de autenticidad: la garantía es
 * la RE-CONSULTA del pago a la API de MP con NUESTRO access token. Nadie puede fabricar
 * un pago aprobado — el status y el external_reference los devuelve MP, no el mensaje.
 * Un mensaje falso, a lo sumo, provoca una consulta que no encuentra nada; para que ese
 * "a lo sumo" no sea un vector de abuso (DoS), el endpoint está limitado por IP. La firma
 * se sigue calculando (auditoría), pero no bloquea. Idempotente; responde 200 rápido.
 */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        // Límite por IP: evita que el endpoint (que actúa sin exigir firma) sea abusado.
        // Holgado para los reintentos legítimos de MP (llegan desde varias IPs de MP).
        $clave = 'mp-webhook:' . $request->ip();
        if (RateLimiter::tooManyAttempts($clave, 90)) {
            return response()->json(['error' => 'demasiadas solicitudes'], 429);
        }
        RateLimiter::hit($clave, 60);

        // La firma se calcula para auditoría (¿vino por el canal moderno?), no bloquea.
        $firmada = MercadoPago::firmaValida($request);

        // Solo eventos de pago (el IPN también avisa merchant_order, que ignoramos).
        if ($request->input('type', $request->query('topic')) !== 'payment') {
            return response()->json(['ok' => true]);
        }

        // El id del pago llega como data.id (webhook moderno) o id (IPN viejo).
        $paymentId = (string) ($request->input('data.id')
            ?: $request->query('data_id')
            ?: $request->query('id', ''));
        if ($paymentId === '') {
            return response()->json(['ok' => true]);
        }

        // FUENTE DE VERDAD: re-consultar el pago a MP con nuestro token. Esta llamada
        // es la que autentica el evento (no la firma): solo devuelve pagos de NUESTRA
        // cuenta, con su status y external_reference reales.
        $pago = MercadoPago::consultarPago($paymentId);
        if (! $pago) {
            // 500 → MP reintenta (el pago puede no estar disponible aún, o el id es falso).
            return response()->json(['error' => 'pago no consultable'], 500);
        }

        $pedido = Pedido::where('numero', (string) ($pago['external_reference'] ?? ''))->first();
        if (! $pedido) {
            Log::warning('MP webhook: pedido no encontrado', ['payment' => $paymentId, 'ref' => $pago['external_reference'] ?? null]);
            return response()->json(['ok' => true]);   // 200: reintentarlo no lo va a arreglar
        }

        $status = (string) ($pago['status'] ?? '');

        // Idempotencia: si ya está pagado con este mismo pago, no hay nada que hacer.
        if ($pedido->pagado_at && $pedido->mp_payment_id === $paymentId) {
            return response()->json(['ok' => true]);
        }

        $pedido->forceFill([
            'mp_payment_id' => $paymentId,
            'mp_status'     => $status,
            // Regla de oro: pagado SOLO con approved. Nunca se des-paga desde acá.
            'pagado_at'     => $status === 'approved' ? ($pedido->pagado_at ?? now()) : $pedido->pagado_at,
        ])->save();

        Log::info('MP webhook procesado', ['pedido' => $pedido->numero, 'payment' => $paymentId, 'status' => $status, 'firmada' => $firmada]);

        return response()->json(['ok' => true]);
    }
}

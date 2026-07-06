<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Support\MercadoPago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook de pagos de Mercado Pago. Contrato (skill comercio-argentina):
 *  1. Verificar la firma x-signature — sin firma válida, 403 y nada más.
 *  2. El body solo trae el ID: RE-consultar el pago a la API (fuente de verdad).
 *  3. Idempotente: el mismo pago puede notificarse N veces.
 *  4. Responder 200 rápido (MP reintenta ante otra cosa).
 */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! MercadoPago::firmaValida($request)) {
            Log::warning('MP webhook: firma inválida', ['ip' => $request->ip()]);
            return response()->json(['error' => 'firma inválida'], 403);
        }

        // Solo nos interesan los eventos de pago.
        if ($request->input('type', $request->query('topic')) !== 'payment') {
            return response()->json(['ok' => true]);
        }

        $paymentId = (string) ($request->input('data.id') ?: $request->query('data_id', ''));
        if ($paymentId === '') {
            return response()->json(['ok' => true]);
        }

        $pago = MercadoPago::consultarPago($paymentId);
        if (! $pago) {
            // 500 → MP reintenta más tarde (el pago puede no estar disponible aún).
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

        Log::info('MP webhook procesado', ['pedido' => $pedido->numero, 'payment' => $paymentId, 'status' => $status]);

        return response()->json(['ok' => true]);
    }
}

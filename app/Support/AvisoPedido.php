<?php

namespace App\Support;

use App\Mail\PedidoNuevoMail;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Avisa al equipo que entró un PEDIDO NUEVO por la web. Multicanal y tolerante a
// fallos: si un canal no está configurado, se saltea; si falla, se loguea pero
// NUNCA rompe la creación del pedido. Canales: email (casillas fijas + el vendedor
// del cliente) y Telegram (bot). El aviso "vivo" del panel (sonido) es aparte.
class AvisoPedido
{
    public static function nuevo(Pedido $pedido): void
    {
        try {
            self::email($pedido);
        } catch (\Throwable $e) {
            Log::warning('Aviso de pedido por email falló: ' . $e->getMessage());
        }

        try {
            self::telegram($pedido);
        } catch (\Throwable $e) {
            Log::warning('Aviso de pedido por Telegram falló: ' . $e->getMessage());
        }
    }

    /** Avisa al equipo que un cliente SOLICITÓ cancelar un pedido ya en armado. */
    public static function solicitudCancelacion(Pedido $pedido, ?string $motivo = null): void
    {
        try {
            $token = config('services.avisos.telegram_token');
            $chat = config('services.avisos.telegram_chat');
            if (! $token || ! $chat) {
                return;   // sin bot configurado → apagado
            }

            $texto = "⚠️ <b>Solicitud de cancelación — pedido {$pedido->numero}</b>\n"
                . 'Cliente: ' . e($pedido->razon_social) . " (N° {$pedido->cod_client})\n"
                . 'Estado actual: ' . e($pedido->estado);
            if ($motivo && trim($motivo) !== '') {
                $texto .= "\nMotivo: " . e(mb_substr(trim($motivo), 0, 255));
            }

            Log::info('[bot] aviso enviado', ['tipo' => 'solicitud-cancelacion', 'pedido' => $pedido->numero, 'chat' => $chat, 'texto' => $texto]);
            Http::asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chat,
                'text'       => $texto,
                'parse_mode' => 'HTML',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Aviso de solicitud de cancelación falló: ' . $e->getMessage());
        }
    }

    /** Avisa al equipo que un cliente NOTIFICÓ el pago de un pedido (para que lo confirmen). */
    public static function pagoNotificado(Pedido $pedido): void
    {
        try {
            $token = config('services.avisos.telegram_token');
            $chat = config('services.avisos.telegram_chat');
            if (! $token || ! $chat) {
                return;
            }

            $texto = "💰 <b>Pago notificado — pedido {$pedido->numero}</b>\n"
                . 'Cliente: ' . e($pedido->razon_social) . " (N° {$pedido->cod_client})\n"
                . 'Total: $' . number_format((float) $pedido->total, 0, ',', '.');
            if ($pedido->totalRetenciones() > 0) {
                $texto .= "\nRetenciones: −$" . number_format($pedido->totalRetenciones(), 0, ',', '.')
                    . ' · Neto: $' . number_format($pedido->netoConRetenciones(), 0, ',', '.');
            }

            Log::info('[bot] aviso enviado', ['tipo' => 'pago-notificado', 'pedido' => $pedido->numero, 'chat' => $chat, 'texto' => $texto]);
            Http::asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chat,
                'text'       => $texto,
                'parse_mode' => 'HTML',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Aviso de pago notificado falló: ' . $e->getMessage());
        }
    }

    private static function email(Pedido $pedido): void
    {
        $destinos = config('services.avisos.emails', []);

        // Sumar el email del vendedor del cliente (si lo tiene cargado).
        $codVend = $pedido->cliente?->cod_vended;
        if ($codVend) {
            $vend = User::where('cod_vended', $codVend)->whereNotNull('email')->first();
            if ($vend?->email) {
                $destinos[] = $vend->email;
            }
        }

        $destinos = array_values(array_unique(array_filter($destinos)));
        if (empty($destinos)) {
            return;   // sin destinatarios configurados → apagado
        }

        Mail::to($destinos)->send(new PedidoNuevoMail($pedido));
    }

    private static function telegram(Pedido $pedido): void
    {
        $token = config('services.avisos.telegram_token');
        $chat = config('services.avisos.telegram_chat');
        if (! $token || ! $chat) {
            return;   // sin bot configurado → apagado
        }

        $texto = self::texto($pedido);
        Log::info('[bot] aviso enviado', ['tipo' => 'pedido-nuevo', 'pedido' => $pedido->numero, 'chat' => $chat, 'texto' => $texto]);
        Http::asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id'    => $chat,
            'text'       => $texto,
            'parse_mode' => 'HTML',
        ]);
    }

    /** Texto corto del aviso (sirve para Telegram y como resumen). */
    public static function texto(Pedido $pedido): string
    {
        return "🛒 <b>Nuevo pedido {$pedido->numero}</b>\n"
            . 'Cliente: ' . e($pedido->razon_social) . " (N° {$pedido->cod_client})\n"
            . "{$pedido->unidades} u. · $" . number_format((float) $pedido->total, 0, ',', '.');
    }
}

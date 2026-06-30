<?php

namespace App\Support;

use App\Models\Rma;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Avisa al equipo que entró una DEVOLUCIÓN nueva por la web. Mismo criterio que
// AvisoPedido: tolerante a fallos (si el canal no está configurado se saltea; si
// falla, se loguea pero NUNCA rompe la creación del RMA). Hoy va por Telegram (el
// canal que está andando); el email queda para cuando haya SMTP. Tapa el agujero de
// que un reclamo quedaba invisible hasta que alguien mirara el panel.
class AvisoRma
{
    public static function nueva(Rma $rma): void
    {
        try {
            self::telegram($rma);
        } catch (\Throwable $e) {
            Log::warning('Aviso de devolución por Telegram falló: ' . $e->getMessage());
        }
    }

    private static function telegram(Rma $rma): void
    {
        $token = config('services.avisos.telegram_token');
        $chat = config('services.avisos.telegram_chat');
        if (! $token || ! $chat) {
            return;   // sin bot configurado → apagado
        }

        $texto = self::texto($rma);
        Log::info('[bot] aviso enviado', ['tipo' => 'rma-nueva', 'rma' => $rma->numero, 'chat' => $chat, 'texto' => $texto]);
        Http::asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id'    => $chat,
            'text'       => $texto,
            'parse_mode' => 'HTML',
        ]);
    }

    public static function texto(Rma $rma): string
    {
        $items = $rma->lineas
            ->map(fn ($l) => '• ' . e($l->descripcion) . ' — ' . $l->motivoLabel() . ' (pide ' . $l->resolucionPrefLabel() . ')')
            ->implode("\n");

        return "↩️ <b>Nueva devolución {$rma->numero}</b>\n"
            . 'Cliente: ' . e($rma->razon_social) . " (N° {$rma->cod_client})\n"
            . ($rma->n_comp ? "Factura: {$rma->t_comp} {$rma->n_comp}\n" : '')
            . $items;
    }
}

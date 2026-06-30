<?php

namespace App\Console\Commands;

use App\Models\Pedido;
use App\Support\Dolar;
use Illuminate\Console\Command;

/**
 * Vigencia del precio congelado (decisión Lucas 2026-06-19). Recorre los pedidos
 * IMPAGOS cuyo precio ya pasó las 48 hs de garantía y, si el dólar varió más del umbral
 * (10% por defecto) respecto del congelado, los reajusta automáticamente al nuevo dólar.
 * NUNCA reajusta con el dólar de respaldo (si la cotización no es confiable, no toca nada).
 * Pensado para correr periódicamente (Task Scheduler / schedule:run).
 */
class ReajustarDolarPedidos extends Command
{
    protected $signature = 'pedidos:reajustar-dolar {--umbral=10 : % de variación del dólar que dispara el reajuste}';

    protected $description = 'Reajusta pedidos impagos vencidos (48h) si el dólar varió más del umbral. Con reservas activas, en vez de reajustar los CANCELA y libera el stock.';

    public function handle(): int
    {
        // Con las RESERVAS activas el precio ya NO se reajusta: un pedido finalizado e impago
        // que pasó las 48 hs se CANCELA (y libera el stock). Reemplaza al reajuste por dólar.
        if (\App\Support\Reservas::activo()) {
            return $this->cancelarVencidos();
        }

        if (! Dolar::confiable()) {
            $this->warn('Dólar no confiable (fuente caída / sin caché): no se reajusta nada.');
            return self::SUCCESS;
        }

        $dolar = Dolar::venta();
        $umbral = max(0, (float) $this->option('umbral')) / 100;

        $candidatos = Pedido::with('lineas')
            ->whereNull('pagado_at')->whereNull('cancelado_at')->whereNull('subido_tango_at')
            ->whereIn('estado', Pedido::EDITABLES)
            ->where('dolar', '>', 0)
            ->get()
            ->filter(fn (Pedido $p) => $p->vigenciaVence()->isPast());

        $reajustados = 0;
        foreach ($candidatos as $p) {
            $viejo = (int) $p->dolar;
            $variacion = abs($dolar - $viejo) / $viejo;
            if ($variacion <= $umbral) {
                continue;   // dentro del umbral: el precio se mantiene aunque haya vencido
            }
            if ($p->reajustarADolar($dolar)) {
                $reajustados++;
                $this->line("Pedido {$p->numero}: dólar \${$viejo} → \${$dolar} (var " . round($variacion * 100, 1) . '%).');
            }
        }

        $this->info("Listo: {$reajustados} pedido(s) reajustado(s) al dólar \${$dolar}.");

        return self::SUCCESS;
    }

    /**
     * Reservas activas: cancela los pedidos FINALIZADOS e impagos cuyo reloj de 48 hs venció.
     * Excepción (guardrail): si el cliente YA notificó el pago, el reloj se frena (está
     * esperando que el staff lo confirme) → no se cancela. Cancelar libera el stock y el cupón.
     */
    private function cancelarVencidos(): int
    {
        $candidatos = Pedido::with('lineas')
            ->whereNull('pagado_at')->whereNull('cancelado_at')->whereNull('subido_tango_at')
            ->whereNull('pago_notificado_at')
            ->whereNotNull('finalizado_at')
            ->get()
            ->filter(fn (Pedido $p) => $p->vigenciaVence()->isPast());

        $cancelados = 0;
        foreach ($candidatos as $p) {
            if ($p->cancelar('sistema', 'Vencido: 48 hs sin pago')) {
                $cancelados++;
                $this->line("Pedido {$p->numero}: cancelado por vencimiento (48 hs sin pago).");
            }
        }

        $this->info("Listo: {$cancelados} pedido(s) cancelado(s) por vencimiento.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Mail\FacturaMail;
use App\Models\Factura;
use App\Support\Arca\Facturador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Emite las facturas pendientes (y reintenta las que fallaron por un problema técnico) y
 * manda cada factura emitida por mail al cliente. Lo corre el scheduler cada minuto.
 */
class ArcaEmitir extends Command
{
    protected $signature = 'arca:emitir {--factura= : emitir solo esta factura (id)}';

    protected $description = 'Pide el CAE a ARCA de las facturas pendientes y las envía al cliente.';

    public function handle(): int
    {
        if (! Facturador::habilitado()) {
            $this->line('Facturación ARCA deshabilitada (ARCA_HABILITADO / CUIT / punto de venta).');

            return self::SUCCESS;
        }

        $query = Factura::with('pedido.cliente')->where('entorno', config('arca.entorno'));
        if ($id = $this->option('factura')) {
            $query->whereKey($id)->whereIn('estado', ['pendiente', 'error', 'rechazada']);
        } else {
            $query->where(fn ($q) => $q->where('estado', 'pendiente')
                ->orWhere(fn ($q) => $q->where('estado', 'error')->where('intentos', '<', (int) config('arca.max_intentos'))));
        }

        foreach ($query->orderBy('id')->limit(50)->get() as $factura) {
            // Back-off simple: tras un error, esperar intentos^2 minutos antes de reintentar.
            if (! $this->option('factura') && $factura->estado === 'error'
                && $factura->updated_at->gt(now()->subMinutes($factura->intentos ** 2))) {
                continue;
            }

            $factura = Facturador::emitir($factura);
            $this->line("Pedido {$factura->pedido->numero}: {$factura->estado}"
                . ($factura->emitida() ? " {$factura->numeroFormateado()} CAE {$factura->cae}" : " — {$factura->ultimo_error}"));
        }

        $this->enviarMails();

        return self::SUCCESS;
    }

    private function enviarMails(): void
    {
        $sinEnviar = Factura::with('pedido.cliente')->where('estado', 'emitida')->whereNull('enviada_at')
            ->where('entorno', config('arca.entorno'))->limit(50)->get();

        foreach ($sinEnviar as $f) {
            $email = $f->pedido?->cliente?->email;
            if (! $email) {
                $f->update(['enviada_at' => now()]);   // sin mail: queda solo para descarga

                continue;
            }
            try {
                Mail::to($email)->send(new FacturaMail($f));
                $f->update(['enviada_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning('Factura: no se pudo enviar el mail', ['factura' => $f->id, 'error' => $e->getMessage()]);
            }
        }
    }
}

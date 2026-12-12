<?php

namespace App\Livewire;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Carrito;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

// "Mis pedidos" del cliente: ve sus pedidos, el estado de cada uno, descarga el
// Excel y puede "volver a pedir" (recarga el carrito con ese pedido).
class MisPedidos extends Component
{
    use WithFileUploads;
    /** El cliente confirma que recibió su pedido enviado → pasa a "recibido". */
    public function confirmarRecepcion(int $pedidoId): void
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = Pedido::where('cliente_id', $cliente->id)->find($pedidoId);
        if ($pedido) {
            $pedido->confirmarRecepcion('cliente');
        }
    }

    /** El cliente cancela su propio pedido. Solo mientras está "En espera" (antes del armado). */
    public function cancelar(int $pedidoId): void
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = Pedido::where('cliente_id', $cliente->id)->find($pedidoId);
        if ($pedido && $pedido->estado === 'en_espera' && ! $pedido->cancelado()) {
            $pedido->cancelar('cliente', 'Cancelado por el cliente');
        }
    }

    // --- Solicitud de cancelación (pedido ya en armado) ---
    public ?int $solicitandoId = null;
    public string $motivoSolicitud = '';

    /** Abre el modal para SOLICITAR la cancelación de un pedido ya en armado. */
    public function abrirSolicitud(int $pedidoId): void
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = Pedido::where('cliente_id', $cliente->id)->find($pedidoId);
        if ($pedido && $pedido->puedeSolicitarCancelacion()) {
            $this->solicitandoId = $pedido->id;
            $this->motivoSolicitud = '';
        }
    }

    public function cerrarSolicitud(): void
    {
        $this->reset(['solicitandoId', 'motivoSolicitud']);
    }

    /** Envía la solicitud: NO cancela el pedido, lo marca y avisa al staff. */
    public function enviarSolicitud(): void
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = $this->solicitandoId
            ? Pedido::where('cliente_id', $cliente->id)->find($this->solicitandoId)
            : null;

        if ($pedido && $pedido->solicitarCancelacion($this->motivoSolicitud)) {
            \App\Support\AvisoPedido::solicitudCancelacion($pedido, $this->motivoSolicitud);
            session()->flash('aviso_cancelacion', 'Enviamos tu pedido de cancelación al equipo. Te vamos a avisar.');
        }

        $this->cerrarSolicitud();
    }

    // --- Notificar pago (circuito de compra: cliente avisa el pago + comprobante + retenciones) ---
    public ?int $pagandoId = null;
    public $pagoComprobante = null;        // archivo (img/pdf) del comprobante de transferencia
    public array $retenciones = [];        // [['tipo'=>'iva','monto'=>''], ...]
    public array $retComprobantes = [];    // certificados de retención (img/pdf)

    public function abrirPago(int $pedidoId): void
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = Pedido::where('cliente_id', $cliente->id)->find($pedidoId);
        if ($pedido && ! $pedido->cancelado() && ! $pedido->pagado()) {
            $this->pagandoId = $pedido->id;
            $this->reset(['pagoComprobante', 'retenciones', 'retComprobantes']);
            $this->resetErrorBag();
        }
    }

    public function cerrarPago(): void
    {
        $this->reset(['pagandoId', 'pagoComprobante', 'retenciones', 'retComprobantes']);
        $this->resetErrorBag();
    }

    public function agregarRetencion(): void
    {
        $this->retenciones[] = ['tipo' => 'iva', 'monto' => ''];
    }

    public function quitarRetencion(int $i): void
    {
        unset($this->retenciones[$i]);
        $this->retenciones = array_values($this->retenciones);
    }

    /** El cliente notifica el pago: sube el comprobante (+ retenciones) y avisa al staff. NO confirma (eso lo hace el staff). */
    public function enviarPago(): void
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = $this->pagandoId ? Pedido::where('cliente_id', $cliente->id)->find($this->pagandoId) : null;
        if (! $pedido || $pedido->cancelado() || $pedido->pagado()) {
            $this->cerrarPago();
            return;
        }

        $this->validate([
            'pagoComprobante'     => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            'retenciones.*.tipo'  => ['required', 'in:suss,iibb,iva,ganancias'],
            'retenciones.*.monto' => ['required', 'numeric', 'min:1'],
            'retComprobantes.*'   => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ], [], ['pagoComprobante' => 'comprobante de pago']);

        $rutaPago = $this->pagoComprobante->store('pagos', 'local');
        $rutasRet = [];
        foreach ($this->retComprobantes as $f) {
            $rutasRet[] = $f->store('pagos', 'local');
        }
        $rets = collect($this->retenciones)
            ->map(fn ($r) => ['tipo' => $r['tipo'] ?? '', 'monto' => (int) ($r['monto'] ?? 0)])
            ->filter(fn ($r) => $r['tipo'] !== '' && $r['monto'] > 0)
            ->values();

        DB::transaction(function () use ($pedido, $rutaPago, $rutasRet, $rets) {
            $pedido->update([
                'pago_notificado_at'     => now(),
                'pago_comprobante'       => $rutaPago,
                'retencion_comprobantes' => $rutasRet ?: null,
            ]);
            $pedido->retenciones()->delete();   // por si re-notifica
            foreach ($rets as $r) {
                $pedido->retenciones()->create($r);
            }
        });

        \App\Support\AvisoPedido::pagoNotificado($pedido->fresh());
        session()->flash('aviso_pago', 'Notificamos tu pago al equipo. Te lo confirmamos a la brevedad.');
        $this->cerrarPago();
    }

    /** Paga (o reintenta pagar) un pedido con Mercado Pago: redirige al Checkout Pro. */
    public function pagarMp(int $pedidoId)
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = Pedido::where('cliente_id', $cliente->id)->find($pedidoId);

        if (! $pedido || $pedido->pagado() || $pedido->cancelado() || ! \App\Support\MercadoPago::habilitado()) {
            return;
        }

        $initPoint = \App\Support\MercadoPago::crearPreferencia($pedido);
        if (! $initPoint) {
            session()->flash('aviso_pago', 'No pudimos iniciar el pago online en este momento. Probá de nuevo en unos minutos.');
            return;
        }

        return $this->redirect($initPoint);   // externo, sin wire:navigate
    }

    /** Recarga el carrito con las líneas de un pedido anterior (recompra rápida). */
    public function volverAPedir(int $pedidoId)
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        $pedido = Pedido::where('cliente_id', $cliente->id)->with('lineas')->find($pedidoId);
        if (! $pedido) {
            return;
        }

        // Solo recargamos lo que SIGUE publicable: un producto despublicado / sin precio /
        // sin stock desde aquel pedido no debe entrar al carrito (terminaría en un pedido
        // a precio 0 o desapareciendo en silencio al confirmar).
        $codigos = $pedido->lineas->pluck('codigo')->all();
        $publicables = Producto::publicable()->whereIn('codigo', $codigos)->pluck('codigo')->flip();

        $omitidos = 0;
        foreach ($pedido->lineas as $l) {
            if ($publicables->has($l->codigo)) {
                Carrito::establecer($l->codigo, $l->cantidad, $l->variante ?? '');
            } else {
                $omitidos++;
            }
        }

        if ($omitidos > 0) {
            session()->flash('aviso_recompra', $omitidos === 1
                ? 'Un producto de ese pedido ya no está disponible y no se agregó.'
                : "{$omitidos} productos de ese pedido ya no están disponibles y no se agregaron.");
        }

        $this->dispatch('carrito-actualizado');

        return $this->redirect(route('carrito'), navigate: true);
    }

    public function render()
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();

        $pedidos = Pedido::where('cliente_id', $cliente->id)
            ->with('facturas')
            ->withCount('lineas')
            ->latest()
            ->get();

        return view('livewire.mis-pedidos', [
            'pedidos' => $pedidos,
            'estados' => Pedido::ESTADOS,
        ]);
    }
}

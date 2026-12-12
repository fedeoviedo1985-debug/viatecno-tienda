<?php

namespace App\Livewire;

use App\Models\Pedido;
use App\Support\Imagen;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

// Gestión de pedidos (guard 'staff'). Aislamiento por rol (Fase E):
//  - Dev y CEO ven TODOS los pedidos.
//  - El vendedor ve SOLO los pedidos de SUS clientes (cliente.cod_vended).
// AVANZAR el estado (en_espera -> en_armado -> en_chequeo -> listo) es SOLO Dev;
// CEO y vendedor lo ven de solo lectura.
class GestionPedidos extends Component
{
    use WithPagination;
    use WithFileUploads;

    public string $filtroEstado = '';

    // --- Carga de datos de envío (Dev) ---
    public ?int $envioId = null;
    public string $eGuia = '';
    public string $eTransporte = '';
    public $eFoto = null;

    // --- Cancelación de pedido (Dev) ---
    public ?int $cancelarId = null;
    public string $motivoCancel = '';
    public bool $cancelTango = false;   // ¿el pedido a cancelar ya está en Tango? (aviso fuerte)

    /** Avanza el pedido al siguiente estado del flujo y registra los tiempos de armado. */
    public function avanzar(int $pedidoId): void
    {
        // Solo el Dev gestiona los estados (CEO/vendedor son de solo lectura).
        abort_unless(Auth::guard('staff')->user()?->puedeGestionarPedidos(), 403);

        $pedido = Pedido::find($pedidoId);
        if (! $pedido) {
            return;
        }

        if ($pedido->cancelado()) {
            return;   // un pedido cancelado no avanza
        }

        $siguiente = $pedido->estadoSiguiente();
        if (! $siguiente) {
            return;   // ya está finalizado
        }

        $cambios = ['estado' => $siguiente];
        if ($siguiente === 'en_armado' && ! $pedido->armado_inicio_at) {
            $cambios['armado_inicio_at'] = now();
        }
        if ($siguiente === 'listo') {
            $cambios['armado_fin_at'] = now();
            // "Listo para abonar" = el pedido lo finalizamos nosotros → arranca el reloj de
            // 48 hs (precio + reserva). La demora del armado NO le cuenta al cliente. No se
            // reinicia si ya estaba finalizado.
            if (! $pedido->finalizado_at) {
                $cambios['finalizado_at'] = now();
            }
        }
        if ($siguiente === 'enviado') {
            $cambios['enviado_at'] = now();
        }
        if ($siguiente === 'recibido') {
            $cambios['recibido_at'] = now();
            $cambios['recibido_por'] = 'dev';
        }
        $pedido->update($cambios);
    }

    /** Abre el form de datos de envío (Dev). */
    public function abrirEnvio(int $pedidoId): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeGestionarPedidos(), 403);
        $p = Pedido::findOrFail($pedidoId);
        $this->envioId = $p->id;
        $this->eGuia = (string) $p->guia;
        $this->eTransporte = (string) $p->transporte;
        $this->eFoto = null;
        $this->resetErrorBag();
    }

    public function cerrarEnvio(): void
    {
        $this->reset(['envioId', 'eGuia', 'eTransporte', 'eFoto']);
        $this->resetErrorBag();
    }

    /** Guarda Nº de guía + transporte (+ foto opcional) de un pedido enviado (Dev). */
    public function guardarEnvio(): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeGestionarPedidos(), 403);
        $this->validate([
            'eGuia'       => ['nullable', 'string', 'max:80'],
            'eTransporte' => ['nullable', 'string', 'max:120'],
            'eFoto'       => ['nullable', 'image', 'max:6144'],
        ]);

        $p = Pedido::findOrFail($this->envioId);
        $datos = ['guia' => trim($this->eGuia) ?: null, 'transporte' => trim($this->eTransporte) ?: null];
        if ($this->eFoto) {
            $datos['guia_foto'] = Imagen::guardarGuia($this->eFoto, $p->numero);
        }
        $p->update($datos);

        $this->cerrarEnvio();
        $this->dispatch('guardado');
    }

    /**
     * ¿El staff logueado puede OPERAR este pedido? Dev/CEO cualquiera; el vendedor solo
     * los de SU cartera. OJO: exige cod_vended NO vacío antes de comparar, o un usuario
     * con cod_vended null matchearía contra clientes sin vendedor (null === null).
     */
    private function puedeOperar(?Pedido $pedido): bool
    {
        $user = Auth::guard('staff')->user();
        if (! $user || ! $pedido) {
            return false;
        }
        if ($user->veTodo()) {
            return true;
        }
        return $user->esVendedor() && filled($user->cod_vended)
            && $pedido->cliente && $pedido->cliente->cod_vended === $user->cod_vended;
    }

    /** Confirma la recepción (Dev/CEO cualquier pedido; vendedor solo el de su cliente). */
    public function confirmarRecepcion(int $pedidoId): void
    {
        $pedido = Pedido::with('cliente')->find($pedidoId);
        abort_unless($this->puedeOperar($pedido), 403);

        $pedido->confirmarRecepcion(Auth::guard('staff')->user()->rol);
        $this->dispatch('guardado');
    }

    /** Abre el modal de cancelación (Dev/CEO o el vendedor del cliente). Avisa si ya está en Tango. */
    public function abrirCancelar(int $pedidoId): void
    {
        $p = Pedido::with('cliente')->findOrFail($pedidoId);
        abort_unless($this->puedeOperar($p), 403);
        if ($p->cancelado()) {
            return;
        }
        $this->cancelarId = $p->id;
        $this->cancelTango = $p->subidoATango();
        $this->motivoCancel = '';
        $this->resetErrorBag();
    }

    public function cerrarCancelar(): void
    {
        $this->reset(['cancelarId', 'motivoCancel', 'cancelTango']);
        $this->resetErrorBag();
    }

    /** Cancela el pedido con motivo (Dev/CEO o el vendedor del cliente). NO toca Tango. */
    public function cancelar(): void
    {
        // Auth ANTES de validar el input: un usuario sin permiso recibe 403 igual.
        $pedido = $this->cancelarId ? Pedido::with('cliente')->find($this->cancelarId) : null;
        abort_unless($this->puedeOperar($pedido), 403);

        $this->validate(
            ['motivoCancel' => ['required', 'string', 'min:3', 'max:255']],
            [], ['motivoCancel' => 'motivo']
        );

        $pedido->cancelar(Auth::guard('staff')->user()->rol, $this->motivoCancel);

        $this->cerrarCancelar();
        $this->dispatch('guardado');
    }

    /** El staff RECHAZA la solicitud de cancelación del cliente (el pedido sigue su curso). */
    public function rechazarCancelacion(int $pedidoId): void
    {
        $pedido = Pedido::with('cliente')->find($pedidoId);
        abort_unless($this->puedeOperar($pedido), 403);

        $pedido->rechazarSolicitudCancelacion();
        $this->dispatch('guardado');
    }

    /**
     * Factura ARCA: vuelve a poner en cola una factura con error o rechazada. NO llama a ARCA
     * desde la web: la emite `arca:emitir` (scheduler, usuario del sistema dueño del certificado)
     * en el próximo minuto. Se conserva el número reservado para la recuperación anti-duplicado.
     */
    public function reintentarFactura(int $facturaId): void
    {
        $factura = \App\Models\Factura::with('pedido.cliente')->findOrFail($facturaId);
        abort_unless($this->puedeOperar($factura->pedido), 403);

        if (in_array($factura->estado, ['error', 'rechazada'], true)) {
            $factura->update(['estado' => 'pendiente', 'intentos' => 0]);
        }
        $this->dispatch('guardado');
    }

    /** Marca/desmarca un pedido como PAGADO (Dev/CEO o el vendedor del cliente). */
    public function togglePagado(int $pedidoId): void
    {
        $pedido = Pedido::with('cliente')->find($pedidoId);
        abort_unless($this->puedeOperar($pedido), 403);

        $pedido->marcarPagado(! $pedido->pagado(), Auth::guard('staff')->user()->rol);
        $this->dispatch('guardado');
    }

    /**
     * Elimina (soft-delete) un pedido — SOLO basura: prueba, duplicado, spam (Dev).
     * Queda recuperable; no rompe el historial. NO es el camino normal (eso es cancelar).
     */
    public function eliminar(int $pedidoId): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeGestionarPedidos(), 403);
        Pedido::findOrFail($pedidoId)->delete();
        $this->dispatch('guardado');
    }

    public function render()
    {
        $user = Auth::guard('staff')->user();

        $q = Pedido::with(['cliente', 'retenciones', 'facturas'])->withCount('lineas')->latest();

        // Aislamiento: el vendedor solo ve los pedidos de sus clientes.
        if ($user && ! $user->veTodo()) {
            $q->whereHas('cliente', fn ($c) => $c->where('cod_vended', $user->cod_vended));
        }

        // Alerta: pedidos ENVIADOS pendientes de confirmar recepción (en el alcance, sin cancelar).
        $pendientes = (clone $q)->where('estado', 'enviado')->whereNull('cancelado_at')->count();

        // Alerta: clientes que SOLICITARON cancelar (sin resolver).
        $solicitudes = (clone $q)->whereNotNull('cancelacion_solicitada_at')->whereNull('cancelado_at')->count();

        // Alerta: pagos NOTIFICADOS por el cliente, sin confirmar.
        $pagosNotificados = (clone $q)->whereNotNull('pago_notificado_at')->whereNull('pagado_at')->whereNull('cancelado_at')->count();

        if ($this->filtroEstado !== '') {
            $q->where('estado', $this->filtroEstado);
        }

        return view('livewire.gestion-pedidos', [
            'pedidos'     => $q->paginate(20),
            'estados'     => Pedido::ESTADOS,
            'puedeEditar' => (bool) $user?->puedeGestionarPedidos(),
            'esVendedor'  => (bool) $user?->esVendedor(),
            // Operar = cancelar / confirmar recepción: Dev/CEO o el vendedor (su lista ya
            // viene scopeada a su cartera, así que vale para todas las filas que ve).
            'puedeOperar' => (bool) ($user?->veTodo() || $user?->esVendedor()),
            'pendientesRecepcion' => $pendientes,
            'solicitudesCancelacion' => $solicitudes,
            'pagosNotificados' => $pagosNotificados,
        ]);
    }
}

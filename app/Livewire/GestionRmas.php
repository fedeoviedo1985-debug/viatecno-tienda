<?php

namespace App\Livewire;

use App\Models\Rma;
use App\Models\RmaLinea;
use App\Support\Devoluciones;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

// Devoluciones (RMA v2) para el staff. Aislamiento: el vendedor ve solo las de SUS
// clientes; Dev/CEO ven todas. La gestión (autorizar / recibir / resolver) es del
// Dev. El flujo obliga a recibir el producto físicamente ANTES de resolver.
class GestionRmas extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $filtro = '';

    public ?int $editId = null;
    public string $eNota = '';
    public string $eRef = '';   // nº de NC / remito del reemplazo (obligatorio al resolver)
    /** rma_linea_id => nota_credito|reemplazo (resolución final que define el staff) */
    public array $eResol = [];

    private function user()
    {
        return Auth::guard('staff')->user();
    }

    /** ¿Puede GESTIONAR devoluciones? Dev siempre, o una cuenta con el permiso (ej. Federico). */
    private function puedeGestionar(): bool
    {
        return (bool) $this->user()?->puedeGestionarDevoluciones();
    }

    /** Carga el RMA respetando el aislamiento por vendedor. */
    private function cargar(int $id): Rma
    {
        $r = Rma::with('lineas')->findOrFail($id);
        $u = $this->user();
        abort_unless($u->veTodo() || $r->cod_vended === $u->cod_vended, 403);
        return $r;
    }

    public function gestionar(int $id): void
    {
        abort_unless($this->puedeGestionar(), 403);
        $r = $this->cargar($id);
        $this->editId = $r->id;
        $this->eNota = (string) $r->nota;
        $this->eRef = (string) $r->resolucion_ref;
        $this->eResol = $r->lineas->mapWithKeys(fn ($l) => [$l->id => $l->resolucion_final ?: $l->resolucion_pref])->all();
        $this->resetErrorBag();
    }

    public function autorizar(): void
    {
        abort_unless($this->puedeGestionar(), 403);
        $r = $this->cargar($this->editId);
        abort_unless($r->estado === 'solicitada', 422);
        $r->update(['estado' => 'autorizada', 'nota' => trim($this->eNota) ?: null]);
        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function rechazar(): void
    {
        abort_unless($this->puedeGestionar(), 403);
        $r = $this->cargar($this->editId);
        abort_unless(in_array($r->estado, ['solicitada', 'autorizada'], true), 422);
        if (mb_strlen(trim($this->eNota)) < 3) {
            $this->addError('eNota', 'Indicá el motivo del rechazo (lo ve el cliente).');
            return;
        }
        $r->update(['estado' => 'rechazada', 'nota' => trim($this->eNota), 'resuelto_at' => now()]);
        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function marcarRecibida(): void
    {
        abort_unless($this->puedeGestionar(), 403);
        $r = $this->cargar($this->editId);
        abort_unless($r->estado === 'autorizada', 422);
        $r->update([
            'estado'       => 'recibida',
            'recibido_at'  => now(),
            'recibido_por' => $this->user()->name,
            'nota'         => trim($this->eNota) ?: $r->nota,
        ]);
        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function resolver(): void
    {
        abort_unless($this->puedeGestionar(), 403);
        $r = $this->cargar($this->editId);
        abort_unless($r->estado === 'recibida', 422);

        foreach ($r->lineas as $l) {
            $final = (string) ($this->eResol[$l->id] ?? '');
            if (! array_key_exists($final, RmaLinea::RESOLUCIONES)) {
                $this->addError('eResol', 'Definí la resolución de cada artículo.');
                return;
            }
        }
        // Exigir la referencia real (nº de NC o de remito del reemplazo): "resuelta" no
        // puede quedar sin respaldo de que se concretó.
        if (mb_strlen(trim($this->eRef)) < 2) {
            $this->addError('eRef', 'Cargá el nº de la nota de crédito o del remito del reemplazo.');
            return;
        }
        foreach ($r->lineas as $l) {
            $l->update(['resolucion_final' => $this->eResol[$l->id]]);
        }
        $r->update([
            'estado'         => 'resuelta',
            'resuelto_at'    => now(),
            'resolucion_ref' => trim($this->eRef),
            'nota'           => trim($this->eNota) ?: $r->nota,
        ]);
        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function cerrar(): void
    {
        $this->reset(['editId', 'eNota', 'eRef', 'eResol']);
        $this->resetErrorBag();
    }

    public function render()
    {
        $user = $this->user();
        $q = Rma::with(['lineas', 'cliente'])->latest();
        if (! $user->veTodo()) {
            $q->where('cod_vended', $user->cod_vended);
        }
        if ($this->filtro !== '') {
            $q->where('estado', $this->filtro);
        }

        $edit = $this->editId ? Rma::with('lineas')->find($this->editId) : null;

        return view('livewire.gestion-rmas', [
            'rmas'         => $q->paginate(20),
            'esDev'        => $this->puedeGestionar(),
            'estados'      => Rma::ESTADOS,
            'motivos'      => RmaLinea::MOTIVOS,
            'resoluciones' => RmaLinea::RESOLUCIONES,
            'edit'         => $edit,
            'tasa'         => $edit ? Devoluciones::tasa($edit->cod_client) : null,
            'montos'       => $edit ? $edit->montosNC() : null,
        ]);
    }
}

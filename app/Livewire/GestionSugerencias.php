<?php

namespace App\Livewire;

use App\Models\Sugerencia;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

// Sugerencias de los clientes (wishlist) para el staff. Aislamiento: el vendedor
// ve solo las de SUS clientes; Dev/CEO ven todas.
class GestionSugerencias extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $filtro = '';   // '', 'pendientes', 'atendidas'

    public function updatingFiltro(): void
    {
        $this->resetPage();
    }

    public function toggleAtendida(int $id): void
    {
        $user = Auth::guard('staff')->user();
        $s = Sugerencia::find($id);
        if (! $s) {
            return;
        }
        // El vendedor solo toca las de sus clientes.
        abort_unless($user->veTodo() || $s->cod_vended === $user->cod_vended, 403);
        $s->update(['atendida' => ! $s->atendida]);
    }

    public function render()
    {
        $user = Auth::guard('staff')->user();

        $q = Sugerencia::latest();
        if (! $user->veTodo()) {
            $q->where('cod_vended', $user->cod_vended);
        }
        match ($this->filtro) {
            'pendientes' => $q->where('atendida', false),
            'atendidas'  => $q->where('atendida', true),
            default      => null,
        };

        return view('livewire.gestion-sugerencias', [
            'sugerencias' => $q->paginate(20),
        ]);
    }
}

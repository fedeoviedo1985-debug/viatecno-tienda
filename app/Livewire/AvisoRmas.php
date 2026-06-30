<?php

namespace App\Livewire;

use App\Models\Rma;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// Link "Devoluciones" del panel con el contador de RMA nuevos (estado 'solicitada')
// EN VIVO (wire:poll), scopeado por vendedor (cada uno los suyos; Dev/CEO todos).
// Paridad con AvisoPedidos, para no depender solo del aviso por Telegram.
class AvisoRmas extends Component
{
    public int $cuenta = 0;
    public int $visto = 0;

    public function mount(): void
    {
        $this->cuenta = $this->visto = $this->contar();
    }

    public function chequear(): void
    {
        $n = $this->contar();
        if ($n > $this->visto) {
            $this->dispatch('rma-nueva', n: $n);
        }
        $this->cuenta = $n;
        $this->visto = $n;
    }

    private function contar(): int
    {
        $staff = Auth::guard('staff')->user();

        return $staff ? Rma::solicitadas()->delStaff($staff)->count() : 0;
    }

    public function render()
    {
        return view('livewire.aviso-rmas');
    }
}

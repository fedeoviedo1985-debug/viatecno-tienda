<?php

namespace App\Livewire;

use App\Models\Pedido;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// Link "Pedidos" del panel con el contador de pedidos nuevos EN VIVO: se refresca
// solo (wire:poll) y, cuando aparece uno nuevo respecto a lo ya visto, dispara un
// evento al navegador para que suene + avise (lo escucha el layout). Scopeado por
// vendedor (cada uno ve los suyos; Dev/CEO todos).
class AvisoPedidos extends Component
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
            $this->dispatch('pedido-nuevo', n: $n);   // el layout suena + avisa
        }
        $this->cuenta = $n;
        $this->visto = $n;
    }

    private function contar(): int
    {
        $staff = Auth::guard('staff')->user();

        return $staff ? Pedido::nuevos()->delStaff($staff)->count() : 0;
    }

    public function render()
    {
        return view('livewire.aviso-pedidos');
    }
}

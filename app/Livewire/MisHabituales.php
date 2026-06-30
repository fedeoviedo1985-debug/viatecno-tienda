<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManejaCarrito;
use App\Support\Habituales;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// "Comprar de nuevo": los productos que el cliente más compra (de su historial),
// para recompra en 1 clic. Se muestra en la home solo a clientes logueados.
class MisHabituales extends Component
{
    use ManejaCarrito;

    public function render()
    {
        $cliente = Auth::guard('web')->user();   // este panel es del cliente, no del staff
        $productos = $cliente ? Habituales::de($cliente->cod_client, 12) : collect();

        return view('livewire.mis-habituales', ['productos' => $productos]);
    }
}

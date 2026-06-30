<?php

namespace App\Livewire;

use App\Support\Carrito;
use Livewire\Attributes\On;
use Livewire\Component;

// Botón de carrito del header con contador en vivo. Se refresca al recibir
// el evento 'carrito-actualizado' que dispara el catálogo al agregar.
class CarritoContador extends Component
{
    public int $cantidad = 0;

    public function mount(): void
    {
        $this->cantidad = Carrito::cantidadTotal();
    }

    #[On('carrito-actualizado')]
    public function actualizar(): void
    {
        $this->cantidad = Carrito::cantidadTotal();
    }

    public function render()
    {
        return view('livewire.carrito-contador');
    }
}

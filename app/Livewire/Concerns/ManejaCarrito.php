<?php

namespace App\Livewire\Concerns;

use App\Models\Producto;
use App\Support\Carrito;
use Illuminate\Support\Facades\Auth;

// Agregar al carrito (1 clic o cantidades por color). Compartido por el catálogo
// y los carruseles de la home, para no duplicar la lógica.
trait ManejaCarrito
{
    /** Agregar al carrito en 1 clic (1 unidad). Solo clientes logueados. */
    public function agregar(string $codigo)
    {
        if (! Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        if (! Producto::publicable()->where('codigo', $codigo)->exists()) {
            return;
        }

        Carrito::agregar($codigo);
        \App\Support\Tracking::registrar('agregar', $codigo);
        $this->dispatch('carrito-actualizado');
        $this->dispatch('agregado');
    }

    /**
     * Agregar varias cantidades por color de una vez (panel de cantidades).
     * @param array<string,int> $items  código => cantidad
     */
    public function agregarVarios(array $items)
    {
        if (! Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        $disponibles = Producto::publicable()
            ->whereIn('codigo', array_keys($items))
            ->pluck('codigo')
            ->flip();

        $agregados = 0;
        foreach ($items as $codigo => $cantidad) {
            $cantidad = (int) $cantidad;
            if ($cantidad < 1 || ! $disponibles->has($codigo)) {
                continue;
            }
            Carrito::agregar((string) $codigo, $cantidad);
            $agregados += $cantidad;
        }

        if ($agregados > 0) {
            $this->dispatch('carrito-actualizado');
            $this->dispatch('agregado');
        }
    }
}

<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManejaCarrito;
use App\Models\Producto;
use App\Support\Carruseles;
use App\Support\Colecciones;
use Illuminate\Support\Collection;
use Livewire\Component;

// Carruseles de la home, configurables desde el panel Carruseles (App\Support\
// Carruseles). Cada uno se muestra solo si está activo. Reusa la tarjeta del catálogo
// (1 clic + panel de colores) vía el partial compartido y ManejaCarrito.
//  - Nuevos ingresos  = automático por fecha de ingreso (ventana editable) ∪ manual.
//  - Ingresos futuros = artículos en camino (disponibilidad 'en_camino').
//  - Destacados / Ofertas = manual (flag / precio de oferta).
//  - Los más pedidos  = ventas de Tango y/o pedidos web, según configuración.
class CarruselesHome extends Component
{
    use ManejaCarrito;

    private function porGrupo(Collection $grupos, ?\Closure $baseFactory = null): Collection
    {
        $grupos = $grupos->filter()->unique()->values();
        if ($grupos->isEmpty()) {
            return collect();
        }

        $base = $baseFactory ? $baseFactory() : Producto::publicable();
        $variantes = $base->whereIn('grupo', $grupos)->orderBy('descripcion')->get()->groupBy('grupo');

        return $grupos->map(fn ($g) => $variantes->get($g))->filter()->values()
            ->sortByDesc(fn ($vars) => $vars->contains(fn ($v) => $v->fotoUrl() !== null))
            ->values();
    }

    /** Los primeros 12 grupos de una colección, mapeados a variantes (foto-primero). */
    private function carrusel(string $clave): Collection
    {
        if (! Carruseles::activo($clave)) {
            return collect();
        }
        $base = $clave === 'futuros' ? fn () => Colecciones::variantesBase('futuros') : null;

        return $this->porGrupo(Colecciones::grupos($clave)->take(12), $base);
    }

    public function render()
    {
        // Cada carrusel sale de Colecciones (misma fuente que su "ver todo" en ColeccionLista).
        return view('livewire.carruseles-home', [
            'nuevos'      => $this->carrusel('nuevos'),
            'futuros'     => $this->carrusel('futuros'),
            'destacados'  => $this->carrusel('destacados'),
            'ofertas'     => $this->carrusel('ofertas'),
            'masVendidos' => $this->carrusel('mas_pedidos'),
        ]);
    }
}

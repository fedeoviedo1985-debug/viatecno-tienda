<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManejaCarrito;
use App\Support\Colecciones;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado COMPLETO de una colección de la home (Destacados, Los más pedidos, etc.)
 * mostrado como una categoría normal (grilla de tarjetas, paginada). Es el "ver todo"
 * de cada carrusel, para el cliente que no quiere esperar el desplazamiento.
 * Comparte la definición con CarruselesHome vía App\Support\Colecciones.
 */
class ColeccionLista extends Component
{
    use WithPagination;
    use ManejaCarrito;

    #[Locked]
    public string $clave = '';

    public function mount(string $clave): void
    {
        abort_unless(Colecciones::existe($clave), 404);
        $this->clave = $clave;
    }

    public function render()
    {
        $grupos = Colecciones::grupos($this->clave);   // ordenados (ranking en mas_pedidos)
        $perPage = 24;
        $page = $this->getPage();
        $pageGrupos = $grupos->forPage($page, $perPage)->values();

        // Todas las variantes (colores) de los grupos de esta página.
        $variantes = Colecciones::variantesBase($this->clave)
            ->whereIn('grupo', $pageGrupos->all())
            ->orderBy('descripcion')
            ->get()
            ->groupBy('grupo');

        // Respeta el orden de la colección (importante para el ranking de "más pedidos").
        $items = $pageGrupos->map(fn ($g) => $variantes->get($g))->filter()->values();

        $paginador = new LengthAwarePaginator(
            $pageGrupos,
            $grupos->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );

        return view('livewire.coleccion-lista', [
            'titulo'    => Colecciones::titulo($this->clave),
            'icono'     => Colecciones::icono($this->clave),
            'items'     => $items,
            'paginador' => $paginador,
            'total'     => $grupos->count(),
        ]);
    }
}

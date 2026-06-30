<?php

namespace App\Livewire;

use App\Models\Producto;
use App\Support\Buscador as BuscadorInteligente;
use Livewire\Attributes\Computed;
use Livewire\Component;

// Barra de búsqueda ÚNICA (header, fija). Muestra un PREVIEW/autocompletado de
// productos mientras se escribe (en cualquier página) y, en el catálogo, además
// filtra la grilla en vivo. Al enviar (Enter) lleva al catálogo con el término.
class Buscador extends Component
{
    public string $q = '';
    public bool $enCatalogo = false;

    public function mount(): void
    {
        $this->enCatalogo = request()->routeIs('productos');
        $this->q = (string) request('q', '');
    }

    public function updatedQ(): void
    {
        // En el catálogo, además del preview, filtra la grilla en vivo.
        if ($this->enCatalogo) {
            $this->dispatch('buscar', termino: $this->q);
        }
    }

    /** Sugerencias para el preview: 1 por modelo (grupo), búsqueda inteligente. */
    #[Computed]
    public function sugerencias()
    {
        $q = trim($this->q);
        if (mb_strlen($q) < 2) {
            return collect();
        }

        $query = Producto::query()->publicable();
        BuscadorInteligente::aplicar($query, $q);

        return $query->orderBy('descripcion')->limit(40)->get()
            ->unique('grupo')->take(6)->values();
    }

    /** Al elegir una sugerencia, va al catálogo filtrado por ese modelo. */
    public function seleccionar(int $id)
    {
        $p = Producto::find($id);
        $termino = $p ? $p->descripcion : $this->q;
        \App\Support\Tracking::busqueda($termino);

        return $this->redirect(route('productos', ['q' => $termino]), navigate: true);
    }

    public function ir()
    {
        \App\Support\Tracking::busqueda($this->q);

        return $this->redirect(route('productos', ['q' => $this->q]), navigate: true);
    }

    public function render()
    {
        return view('livewire.buscador');
    }
}

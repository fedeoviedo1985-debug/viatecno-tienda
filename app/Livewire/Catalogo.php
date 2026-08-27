<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManejaCarrito;
use App\Models\Producto;
use App\Support\Buscador;
use App\Support\Categoria;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Catalogo extends Component
{
    use WithPagination;
    use ManejaCarrito;

    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    #[Url(except: '')]
    public string $categoria = '';

    #[Url(as: 'sub', except: '')]
    public string $subcategoria = '';

    // Recibe el término en vivo desde la barra única del header.
    #[On('buscar')]
    public function buscar(string $termino): void
    {
        $this->busqueda = $termino;
        $this->resetPage();
    }

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingCategoria(): void
    {
        $this->resetPage();
    }

    public function filtrarCategoria(string $cat): void
    {
        $this->categoria = $this->categoria === $cat ? '' : $cat;
        $this->subcategoria = '';   // al cambiar de categoría, se limpia el 2º nivel
        $this->resetPage();
    }

    public function filtrarSub(string $sub): void
    {
        $this->subcategoria = $this->subcategoria === $sub ? '' : $sub;
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->busqueda = '';
        $this->categoria = '';
        $this->subcategoria = '';
        $this->resetPage();
    }

    public function render()
    {
        $base = Producto::enVidriera();

        if ($this->categoria !== '') {
            $base->where('categoria', $this->categoria);
        }
        if ($this->categoria !== '' && $this->subcategoria !== '') {
            $base->where('subcategoria', $this->subcategoria);
        }
        if (trim($this->busqueda) !== '') {
            Buscador::aplicar($base, $this->busqueda);
        }

        // Categorías "pedido rápido" (vidrios…): UNA tarjeta por FAMILIA (rubro) que
        // abre el pedido masivo por modelo. El resto: una tarjeta por GRUPO (color).
        $familiaMode = Categoria::esPedidoRapido($this->categoria);
        $familias = collect();
        $grupos = null;
        $variantes = collect();

        if ($familiaMode) {
            $familias = $base
                ->selectRaw('rubro, COUNT(DISTINCT grupo) as modelos, MIN(id) as rep_id')
                ->groupBy('rubro')
                ->orderByDesc('modelos')
                ->get()
                ->map(function ($f) {
                    $rep = Producto::find($f->rep_id);
                    return [
                        'rubro'   => $f->rubro,
                        'slug'    => \Illuminate\Support\Str::slug($f->rubro),
                        'label'   => \Illuminate\Support\Str::title(mb_strtolower($f->rubro)),
                        'modelos' => (int) $f->modelos,
                        // Foto representativa: un producto del rubro que TENGA foto
                        // (priorizando Destacados), no el primero a secas → así el tile
                        // muestra imagen real en vez de caer siempre al ícono.
                        'foto'    => \App\Support\FotoCategoria::deRubro($f->rubro),
                        'icono'   => $rep?->categoriaIcono() ?? '•',
                    ];
                });
        } else {
            // Una tarjeta por GRUPO (producto-base): paginamos los grupos, no las variantes.
            $grupos = $base->selectRaw('grupo, COUNT(*) as variantes')
                ->selectRaw(Producto::sqlHayStock() . ' as hay_stock')
                ->groupBy('grupo')
                ->orderByDesc('hay_stock')   // lo que se puede comprar va primero; lo agotado queda de vidriera
                ->orderBy('grupo')
                ->paginate(24);

            // Todas las variantes disponibles de los grupos visibles (todos los colores,
            // aunque la búsqueda haya matcheado solo uno).
            $variantes = Producto::enVidriera()
                ->whereIn('grupo', $grupos->pluck('grupo'))
                ->orderBy('descripcion')
                ->get()
                ->groupBy('grupo');
        }

        // Conteos por categoría (en GRUPOS, que es lo que ve el cliente).
        $conteos = Producto::enVidriera()
            ->selectRaw('categoria, COUNT(DISTINCT grupo) as c')
            ->groupBy('categoria')
            ->pluck('c', 'categoria');

        $categorias = collect(Categoria::claves())
            ->map(fn ($c) => [
                'clave' => $c,
                'label' => Categoria::label($c),
                'icono' => Categoria::icono($c),
                'count' => (int) ($conteos[$c] ?? 0),
                'tieneSub' => (bool) Categoria::subcategorias($c),
            ])
            ->filter(fn ($c) => $c['count'] > 0)
            ->values();

        // 2º nivel: subcategorías (con conteo en grupos) de la categoría activa, si se subdivide.
        $subcategorias = collect();
        if ($this->categoria !== '' && Categoria::subcategorias($this->categoria)) {
            $subConteos = Producto::enVidriera()
                ->where('categoria', $this->categoria)
                ->selectRaw('subcategoria, COUNT(DISTINCT grupo) as c')
                ->groupBy('subcategoria')
                ->pluck('c', 'subcategoria');

            $subcategorias = collect(Categoria::subcategorias($this->categoria))
                ->map(fn ($label, $clave) => [
                    'clave' => $clave,
                    'label' => $label,
                    'count' => (int) ($subConteos[$clave] ?? 0),
                ])
                ->filter(fn ($s) => $s['count'] > 0)
                ->values();
        }

        return view('livewire.catalogo', [
            'familiaMode' => $familiaMode,
            'familias'   => $familias,
            'grupos'     => $grupos,
            'variantes'  => $variantes,
            'categorias' => $categorias,
            'subcategorias' => $subcategorias,
            'totalPublicable' => (int) $conteos->sum(),
        ]);
    }
}

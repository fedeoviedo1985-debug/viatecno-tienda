<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManejaCarrito;
use App\Models\Producto;
use App\Support\Atributos;
use App\Support\Marca;
use Illuminate\Support\Str;
use Livewire\Component;

// Pedido rápido por modelo (Fase D, mayorista): una familia (rubro) y TODOS sus
// modelos en una pantalla, con filtro por marca y cantidad por color → "Agregar
// todo" de una. Pensado para pedir masivamente (vidrios, fundas, etc.).
class PedidoRapido extends Component
{
    use ManejaCarrito;

    public string $rubro = '';
    public string $familia = '';
    public string $categoria = '';

    public function mount(string $familia): void
    {
        // 'familia' es el slug del rubro. Resolvemos contra los rubros publicables.
        $prod = Producto::enVidriera()
            ->get(['rubro', 'categoria'])
            ->first(fn ($p) => Str::slug($p->rubro) === $familia);

        abort_if($prod === null, 404);

        $this->rubro = $prod->rubro;
        $this->categoria = $prod->categoria;
        $this->familia = Str::title(mb_strtolower($prod->rubro));
    }

    public function render()
    {
        // Toda la familia: lo comprable y lo agotado (esto ultimo es vidriera, se consulta).
        $productos = Producto::enVidriera()
            ->where('rubro', $this->rubro)
            ->orderBy('descripcion')
            ->get();

        // Colores del familia para la FOTO HERO (una foto grande arriba que cambia al
        // elegir el color). Cada color con su swatch y una foto representativa (la del
        // tipo+color de la biblioteca, igual para todos los modelos).
        $colores = $productos->groupBy(fn ($p) => $p->colorLabel())
            ->map(fn ($g) => [
                'color' => $g->first()->colorLabel(),
                'sw'    => $g->first()->swatchCss(),
                'foto'  => ($g->first(fn ($p) => $p->fotoUrl()) ?? $g->first())->fotoUrl(),
            ])
            ->values();

        $modelos = $productos->groupBy('grupo')->map(function ($vars) {
            $rep = $vars->first();
            return [
                'label'   => $rep->nombreComercial(),
                'marca'   => (string) $rep->marca,   // atributo persistido, no se re-parsea
                'icono'   => $rep->categoriaIcono(),
                'colores' => $vars->map(fn ($v) => [
                    'codigo' => $v->codigo,
                    'color'  => $v->colorLabel(),
                    'sw'     => $v->swatchCss(),
                    'foto'   => $v->fotoUrl(),
                    'precio' => $v->precioPesos(),
                    'precioFmt' => number_format($v->precioPesos(), 0, ',', '.'),
                    'stock'  => $v->hayStock(),
                ])->values(),
            ];
        })->sortByDesc(fn ($m) => $m['colores']->contains(fn ($c) => $c['stock']) ? 1 : 0)
          ->values();

        // Filtro por marca SOLO cuando la familia se diferencia por modelo de teléfono
        // (en universales/tablets el eje es el tamaño → no hay marcas). El filtrado es
        // en el cliente para no perder las cantidades cargadas al cambiar de marca.
        $marcas = collect();
        if (Atributos::eje($this->rubro) === 'modelo') {
            $marcas = $modelos->pluck('marca')
                ->filter(fn ($m) => $m !== '')
                ->unique()
                ->sortBy(fn ($m) => array_search($m, array_keys(Marca::MARCAS), true))
                ->map(fn ($m) => ['clave' => $m, 'label' => Marca::label($m)])
                ->values();
        }

        return view('livewire.pedido-rapido', [
            'modelos'      => $modelos,
            'marcas'       => $marcas,
            'colores'      => $colores,
            'iconoFamilia' => optional($productos->first())->categoriaIcono() ?? '📦',
        ]);
    }
}

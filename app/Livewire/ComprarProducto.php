<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManejaCarrito;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Livewire\Component;

// Botón de compra de la página propia del producto (cantidades por color).
// La validación real la hace ManejaCarrito contra publicable(): lo agotado no entra
// aunque alguien fuerce el pedido desde el navegador.
class ComprarProducto extends Component
{
    use ManejaCarrito;

    public string $grupo = '';

    public string $codigo = '';

    /** @var array<string,int> código => cantidad */
    public array $cantidades = [];

    public function mount(string $codigo, string $grupo = ''): void
    {
        $this->codigo = $codigo;
        $this->grupo  = $grupo;
    }

    public function variantes(): Collection
    {
        $q = trim($this->grupo) !== ''
            ? Producto::enVidriera()->where('grupo', $this->grupo)
            : Producto::enVidriera()->where('codigo', $this->codigo);

        return $q->orderBy('descripcion')->get()->filter(fn ($v) => $v->hayStock())->values();
    }

    public function agregarSeleccion(): void
    {
        $this->agregarVarios(array_map('intval', $this->cantidades));
        $this->cantidades = [];
    }

    public function render()
    {
        return view('livewire.comprar-producto', ['variantes' => $this->variantes()]);
    }
}

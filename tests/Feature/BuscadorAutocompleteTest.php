<?php

namespace Tests\Feature;

use App\Livewire\Buscador;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

// Autocompletado/preview de la barra de búsqueda del header.
class BuscadorAutocompleteTest extends TestCase
{
    use RefreshDatabase;

    private function prod(string $cod, string $desc, string $grupo, string $color = 'Único'): Producto
    {
        return Producto::create([
            'codigo' => $cod, 'descripcion' => $desc, 'rubro' => 'VIDRIOS', 'categoria' => 'vidrios',
            'grupo' => $grupo, 'color' => $color, 'precio_usd' => 1, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_muestra_sugerencias_al_tipear(): void
    {
        $this->prod('V1', 'VIDRIO 9D SAMSUNG A06', 'VIDRIOS||VIDRIO 9D A06');

        Livewire::test(Buscador::class)
            ->set('q', 'a06')
            ->assertSee('V1')                 // código del producto en el preview
            ->assertSee('Ver todos los resultados');
    }

    public function test_menos_de_2_caracteres_no_sugiere(): void
    {
        $this->prod('V1', 'VIDRIO 9D SAMSUNG A06', 'VIDRIOS||A06');

        Livewire::test(Buscador::class)
            ->set('q', 'a')
            ->assertDontSee('V1');
    }

    public function test_busqueda_inteligente_por_marca(): void
    {
        // "samsung" debe matchear la descripción con "SM" (sinónimo de marca).
        $this->prod('V9', 'VIDRIO 9D SM A06', 'VIDRIOS||SM A06');

        Livewire::test(Buscador::class)
            ->set('q', 'samsung a06')
            ->assertSee('V9');
    }

    public function test_dedupe_por_grupo(): void
    {
        // Dos colores del mismo modelo (mismo grupo) → una sola sugerencia.
        $this->prod('C1', 'CASE A06 NEGRO', 'FUNDAS||CASE A06', 'Negro');
        $this->prod('C2', 'CASE A06 AZUL', 'FUNDAS||CASE A06', 'Azul');

        $comp = Livewire::test(Buscador::class)->set('q', 'case a06');
        $sug = $comp->instance()->sugerencias();
        $this->assertCount(1, $sug);
    }

    public function test_seleccionar_va_al_catalogo(): void
    {
        $p = $this->prod('V1', 'VIDRIO 9D A06', 'VIDRIOS||A06');

        Livewire::test(Buscador::class)
            ->set('q', 'a06')
            ->call('seleccionar', $p->id)
            ->assertRedirect(route('productos', ['q' => 'VIDRIO 9D A06']));
    }

    public function test_no_sugiere_despublicados(): void
    {
        $p = $this->prod('X1', 'VIDRIO 9D A06', 'VIDRIOS||A06');
        $p->update(['activo' => false]);

        Livewire::test(Buscador::class)
            ->set('q', 'a06')
            ->assertDontSee('X1');
    }
}

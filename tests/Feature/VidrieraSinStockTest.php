<?php

namespace Tests\Feature;

use App\Livewire\Buscador;
use App\Livewire\Catalogo;
use App\Models\Producto;
use App\Support\Carrito;
use App\Support\Categoria;
use App\Support\Colecciones;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * La VIDRIERA: los artículos sin stock se ven igual (para que la gente los encuentre
 * buscando y consulte por WhatsApp), pero NO se pueden comprar.
 */
class VidrieraSinStockTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $desc, string $rubro, array $extra = []): Producto
    {
        $sep = Variante::separar($desc);
        $cat = Categoria::de($rubro);

        return Producto::create(array_merge([
            'codigo'         => $codigo,
            'descripcion'    => $desc,
            'rubro'          => $rubro,
            'categoria'      => $cat,
            'subcategoria'   => Categoria::subDe($cat, $rubro, $desc),
            'grupo'          => mb_strtoupper($rubro) . '||' . mb_strtoupper($sep['base']),
            'color'          => $sep['color'],
            'precio_usd'     => 1.0,
            'stock'          => 10,
            'disponibilidad' => 'disponible',
            'activo'         => true,
        ], $extra));
    }

    private function agotado(string $codigo, string $desc, string $rubro): Producto
    {
        return $this->producto($codigo, $desc, $rubro, ['stock' => 0, 'disponibilidad' => 'sin_stock']);
    }

    public function test_el_agotado_se_ve_en_el_catalogo(): void
    {
        $this->agotado('A1', 'CABLE HDMI RARISIMO NEGRO', 'CABLES');

        Livewire::test(Catalogo::class)->assertSee('Rarisimo', false);
    }

    public function test_el_agotado_aparece_en_la_busqueda(): void
    {
        $this->agotado('A1', 'CABLE HDMI RARISIMO NEGRO', 'CABLES');

        $r = Livewire::test(Buscador::class)->set('q', 'rarisimo');

        $this->assertStringContainsString('RARISIMO', json_encode($r->instance()->sugerencias()->pluck('descripcion')));
    }

    public function test_el_agotado_no_se_puede_agregar_al_carrito(): void
    {
        $p = $this->agotado('A1', 'CABLE HDMI RARISIMO NEGRO', 'CABLES');

        Livewire::test(Catalogo::class)->call('agregar', $p->codigo);

        $this->assertSame(0, Carrito::cantidadTotal());
    }

    public function test_el_disponible_si_se_puede_agregar(): void
    {
        $p = $this->producto('B1', 'CABLE HDMI COMUN NEGRO', 'CABLES');

        Livewire::test(Catalogo::class)->call('agregar', $p->codigo);

        $this->assertSame(1, Carrito::cantidadTotal());
    }

    public function test_hay_stock_distingue_comprable_de_vidriera(): void
    {
        $this->assertTrue($this->producto('B1', 'CABLE COMUN NEGRO', 'CABLES')->hayStock());
        $this->assertFalse($this->agotado('A1', 'CABLE RARO NEGRO', 'CABLES')->hayStock());
    }

    public function test_el_inactivo_sigue_sin_verse(): void
    {
        $this->producto('C1', 'CABLE HDMI OCULTO NEGRO', 'CABLES', ['activo' => false]);

        $this->assertSame(0, Producto::enVidriera()->count());
        Livewire::test(Catalogo::class)->assertDontSee('Oculto', false);
    }

    public function test_el_que_no_tiene_precio_sigue_sin_verse(): void
    {
        $this->producto('D1', 'CABLE HDMI SINPRECIO NEGRO', 'CABLES', ['precio_usd' => 0, 'precio_pesos' => 0]);

        $this->assertSame(0, Producto::enVidriera()->count());
    }

    public function test_el_catalogo_pone_primero_lo_que_tiene_stock(): void
    {
        // El agotado va antes alfabéticamente: si el orden fuera solo por grupo, saldría primero.
        $this->agotado('A1', 'AAA CABLE AGOTADO NEGRO', 'CABLES');
        $this->producto('B1', 'ZZZ CABLE CON STOCK NEGRO', 'CABLES');

        $grupos = Livewire::test(Catalogo::class)->viewData('grupos');

        $this->assertStringContainsString('ZZZ', $grupos->first()->grupo);
    }

    public function test_los_carruseles_de_la_home_solo_muestran_comprables(): void
    {
        $this->agotado('A1', 'CABLE HDMI AGOTADO NEGRO', 'CABLES')->update(['destacado' => true]);
        $this->producto('B1', 'CABLE HDMI CON STOCK NEGRO', 'CABLES', ['destacado' => true]);

        $grupos = Colecciones::variantesBase('destacados')->where('destacado', true)->pluck('codigo');

        $this->assertContains('B1', $grupos);
        $this->assertNotContains('A1', $grupos);
    }

    public function test_el_pedido_rapido_no_deja_pedir_lo_agotado(): void
    {
        $p = $this->agotado('A1', 'VIDRIO TEMPLADO 9D SAM A53 NEGRO', 'VIDRIO TEMPLADO');

        Livewire::test(Catalogo::class)->call('agregarVarios', [$p->codigo => 3]);

        $this->assertSame(0, Carrito::cantidadTotal());
    }
}

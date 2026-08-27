<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Support\Carrito;
use App\Support\Categoria;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * La página propia de cada producto y el sitemap: sin esto, tener 20.000 artículos
 * visibles no sirve de nada para que alguien los encuentre buscando en internet.
 */
class ProductoPublicoTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $desc, array $extra = []): Producto
    {
        $rubro = 'CABLES';
        $sep   = Variante::separar($desc);
        $cat   = Categoria::de($rubro);

        return Producto::create(array_merge([
            'codigo'         => $codigo,
            'descripcion'    => $desc,
            'rubro'          => $rubro,
            'categoria'      => $cat,
            'subcategoria'   => Categoria::subDe($cat, $rubro, $desc),
            'grupo'          => mb_strtoupper($rubro) . '||' . mb_strtoupper($sep['base']),
            'color'          => $sep['color'],
            'precio_pesos'   => 12345,
            'precio_usd'     => 0,
            'stock'          => 10,
            'disponibilidad' => 'disponible',
            'activo'         => true,
        ], $extra));
    }

    public function test_la_pagina_del_producto_abre_y_muestra_lo_esencial(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO', [
            'descripcion_tecnica' => "• Tipo de producto: cable HDMI\n• Largo: 1,8 m",
        ]);

        $this->get($p->urlPublica())
            ->assertOk()
            ->assertSee('Rarisimo', false)
            ->assertSee('12.345', false)
            ->assertSee('Ficha técnica', false)
            ->assertSee('Largo: 1,8 m', false);
    }

    public function test_lleva_canonical_y_datos_estructurados(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO');

        $html = $this->get($p->urlPublica())->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="' . $p->urlPublica() . '"', $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('https://schema.org/InStock', $html);
        $this->assertStringContainsString('"priceCurrency":"ARS"', $html);
    }

    public function test_el_agotado_se_indexa_como_sin_stock_y_ofrece_whatsapp(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO', [
            'stock' => 0, 'disponibilidad' => 'sin_stock',
        ]);

        $r = $this->get($p->urlPublica())->assertOk();

        $r->assertSee('Sin stock', false);
        $r->assertSee('wa.me', false);
        $this->assertStringContainsString('https://schema.org/OutOfStock', $r->getContent());
    }

    public function test_el_slug_viejo_redirige_al_canonico(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO');

        $this->get('/producto/nombre-que-ya-no-existe-p' . $p->id)
            ->assertRedirect($p->urlPublica());
    }

    public function test_el_no_publicado_da_404(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI OCULTO NEGRO', ['activo' => false]);

        $this->get($p->urlPublica())->assertNotFound();
        $this->get('/producto/inventado-p999999')->assertNotFound();
        $this->get('/producto/sin-id')->assertNotFound();
    }

    public function test_desde_la_pagina_se_puede_comprar_lo_que_tiene_stock(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO');

        Livewire::test(\App\Livewire\ComprarProducto::class, ['codigo' => $p->codigo, 'grupo' => $p->grupo])
            ->set('cantidades', [$p->codigo => 2])
            ->call('agregarSeleccion');

        $this->assertSame(2, Carrito::cantidadTotal());
    }

    public function test_desde_la_pagina_no_se_puede_comprar_lo_agotado(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO', [
            'stock' => 0, 'disponibilidad' => 'sin_stock',
        ]);

        Livewire::test(\App\Livewire\ComprarProducto::class, ['codigo' => $p->codigo, 'grupo' => $p->grupo])
            ->set('cantidades', [$p->codigo => 2])
            ->call('agregarSeleccion');

        $this->assertSame(0, Carrito::cantidadTotal());
    }

    public function test_la_marca_basura_de_tango_no_sale_publicada(): void
    {
        // 6 de cada 11 artículos tienen marca "otras" o vacía: publicarla como marca
        // real ensucia los datos estructurados y confunde al cliente.
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO', ['marca' => 'otras']);

        $html = $this->get($p->urlPublica())->assertOk()->getContent();

        $this->assertStringNotContainsString('"brand"', $html);
        $this->assertStringNotContainsString('· otras', $html);
    }

    public function test_la_marca_real_si_sale_publicada(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO', ['marca' => 'Kolke']);

        $html = $this->get($p->urlPublica())->assertOk()->getContent();

        $this->assertStringContainsString('"name":"Kolke"', $html);
    }

    public function test_el_sitemap_lista_el_indice_las_paginas_y_los_productos(): void
    {
        $p = $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO');
        $q = $this->producto('A2', 'CABLE HDMI AGOTADO NEGRO', ['stock' => 0, 'disponibilidad' => 'sin_stock']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('sitemap-paginas.xml', false)
            ->assertSee('sitemap-productos-1.xml', false);

        $this->get('/sitemap-paginas.xml')->assertOk()->assertSee(route('productos'), false);

        // El agotado TAMBIEN va al sitemap: es justamente lo que se quiere que se encuentre.
        $this->get('/sitemap-productos-1.xml')
            ->assertOk()
            ->assertSee($p->urlPublica(), false)
            ->assertSee($q->urlPublica(), false);
    }

    public function test_el_sitemap_no_incluye_lo_despublicado(): void
    {
        $oculto = $this->producto('A9', 'CABLE HDMI OCULTO NEGRO', ['activo' => false]);
        $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO');

        $this->get('/sitemap-productos-1.xml')->assertOk()->assertDontSee($oculto->urlPublica(), false);
    }

    public function test_un_tramo_inexistente_da_404(): void
    {
        $this->producto('A1', 'CABLE HDMI RARISIMO NEGRO');

        $this->get('/sitemap-productos-9.xml')->assertNotFound();
    }
}

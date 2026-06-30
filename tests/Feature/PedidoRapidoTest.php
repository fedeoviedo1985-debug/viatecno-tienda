<?php

namespace Tests\Feature;

use App\Livewire\Catalogo;
use App\Livewire\PedidoRapido;
use App\Models\Cliente;
use App\Models\Producto;
use App\Support\Atributos;
use App\Support\Carrito;
use App\Support\Marca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PedidoRapidoTest extends TestCase
{
    use RefreshDatabase;

    private function vidrio(string $codigo, string $desc): Producto
    {
        return Producto::create(Atributos::derivar('VIDRIOS 9D', $desc) + [
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => 'VIDRIOS 9D',
            'precio_usd' => 1.0, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    #[DataProvider('marcas')]
    public function test_deteccion_de_marca(string $texto, string $esperada): void
    {
        $this->assertSame($esperada, Marca::de($texto));
    }

    public static function marcas(): array
    {
        return [
            ['VIDRIO 9D IPH 15 PRO', 'iphone'],
            ['VIDRIO 9D SM A06', 'samsung'],
            ['VIDRIO 9D SMG A16', 'samsung'],
            ['VIDRIO 9D MT G13', 'motorola'],
            ['VIDRIO 9D REDMI 12C', 'xiaomi'],
            ['VIDRIO 9D NOTE 11 PRO', 'xiaomi'], // línea Redmi Note = Xiaomi (sin marca explícita)
            ['VIDRIO 9D NOKIA 2.2', 'nokia'],
            // Código de modelo Samsung sin marca escrita (Galaxy A / S).
            ['COVER REF A06', 'samsung'],
            ['COVER REF A20s', 'samsung'],
            ['COVER REF S25 ULTRA', 'samsung'],
            ['CASE LM2 S23FE', 'samsung'],
            // Universales/sin marca: NO se inventa una marca.
            ['BUMPER TABLET 10 A 11', 'otras'],
            ['AGENDA ECO 4,5-4,8', 'otras'],
            ['ALGO SIN MARCA', 'otras'],
        ];
    }

    public function test_catalogo_vidrios_muestra_familias(): void
    {
        $this->vidrio('V1', 'VIDRIO 9D IPH 15');
        $this->vidrio('V2', 'VIDRIO 9D SM A06');

        $c = Livewire::test(Catalogo::class)->set('categoria', 'vidrios');
        $this->assertTrue($c->viewData('familiaMode'));
        $familias = $c->viewData('familias');
        $this->assertSame('VIDRIOS 9D', $familias->first()['rubro']);
        $this->assertSame(2, $familias->first()['modelos']);
    }

    public function test_pedido_rapido_lista_modelos_y_marcas(): void
    {
        $this->vidrio('V1', 'VIDRIO 9D IPH 15');
        $this->vidrio('V2', 'VIDRIO 9D SM A06');

        $c = Livewire::test(PedidoRapido::class, ['familia' => 'vidrios-9d']);
        $this->assertSame('VIDRIOS 9D', $c->get('rubro'));
        $this->assertCount(2, $c->viewData('modelos'));
        $marcas = $c->viewData('marcas')->pluck('clave')->all();
        $this->assertContains('iphone', $marcas);
        $this->assertContains('samsung', $marcas);
    }

    private function funda(string $codigo, string $desc, string $rubro = 'SILICON CASE'): Producto
    {
        return Producto::create(Atributos::derivar($rubro, $desc) + [
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => $rubro,
            'precio_usd' => 2.0, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_pedido_rapido_fundas_lista_modelos_con_marca(): void
    {
        $this->funda('F1', 'SILICON CASE IPH 15', 'SILICON CASE');
        $this->funda('F2', 'SILICON CASE SM A06', 'SILICON CASE');

        $c = Livewire::test(PedidoRapido::class, ['familia' => 'silicon-case']);
        $this->assertSame('SILICON CASE', $c->get('rubro'));
        $this->assertCount(2, $c->viewData('modelos'));
        // Fundas se piden por modelo → el filtro de marca está disponible.
        $marcas = $c->viewData('marcas')->pluck('clave')->all();
        $this->assertContains('iphone', $marcas);
        $this->assertContains('samsung', $marcas);
    }

    public function test_pedido_rapido_aplica_foto_de_biblioteca_por_color(): void
    {
        \App\Models\FotoColor::olvidar();
        $this->funda('F1', 'SILICON CASE IPH 15 NEGRO', 'SILICON CASE');
        \App\Models\FotoColor::fijar('SILICON CASE', '', 'Negro', 'fotos-color/sil-negro.webp');

        $c = Livewire::test(PedidoRapido::class, ['familia' => 'silicon-case']);
        $foto = $c->viewData('modelos')->first()['colores']->first()['foto'];

        $this->assertStringContainsString('fotos-color/sil-negro.webp', (string) $foto);
    }

    private function cable(string $codigo, string $desc, string $rubro = 'CABLES DE DATOS'): Producto
    {
        return Producto::create(Atributos::derivar($rubro, $desc) + [
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => $rubro,
            'precio_usd' => 1.5, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_cables_no_detectan_marca_falsa_por_metro(): void
    {
        // "1 MT" = 1 metro, NO Motorola. El eje de cables es 'tipo', sin marca.
        $this->assertSame('tipo', Atributos::eje('CABLES DE DATOS'));
        $d = Atributos::derivar('CABLES DE DATOS', 'CABLE TIPO C/TIPO C 1 MT NEGRO');
        $this->assertSame('', $d['marca']);
    }

    public function test_catalogo_cables_ya_no_es_modo_familia(): void
    {
        // Cables salió de PEDIDO_RAPIDO: ahora va en grilla y se separa por subcategoría
        // (Tipo C, Micro USB…), no una tarjeta por rubro. (Detalle en CatalogoTest.)
        $this->cable('C1', 'CABLE TIPO C 1 METRO NEGRO', 'CABLES DE DATOS');
        $this->cable('C2', 'CABLE MICROUSB MALLA M4 ROJO', 'CABLE MALLADO PREMIUM');

        $c = Livewire::test(Catalogo::class)->set('categoria', 'cables');
        $this->assertFalse($c->viewData('familiaMode'));
    }

    public function test_pedido_rapido_cables_sin_filtro_de_marca(): void
    {
        $this->cable('C1', 'CABLE TIPO C/TIPO C 1 MT NEGRO', 'CABLES DE DATOS');
        $this->cable('C2', 'CABLE MICROUSB 1M BL', 'CABLES DE DATOS');

        $c = Livewire::test(PedidoRapido::class, ['familia' => 'cables-de-datos']);
        $this->assertSame('CABLES DE DATOS', $c->get('rubro'));
        // Cables: eje 'tipo' → sin filtro de marca (no muestra un "Motorola" falso).
        $this->assertCount(0, $c->viewData('marcas'));
    }

    public function test_pedido_rapido_explicita_el_color_aunque_sea_uno_solo(): void
    {
        // A25 silicona: solo el rosa disponible (los demás sin stock) → 1 color publicable.
        $cli = Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'T', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $this->actingAs($cli);
        $this->funda('SCROSA', 'SILICON CASE A25 ROSA', 'SILICON CASE');

        // Un solo color, pero REAL → debe explicitar "Rosa" (antes quedaba sin color).
        Livewire::test(PedidoRapido::class, ['familia' => 'silicon-case'])
            ->assertSee('Rosa');
    }

    public function test_pedido_rapido_no_muestra_unico_en_productos_sin_color(): void
    {
        $cli = Cliente::create([
            'cod_client' => '00002', 'razon_social' => 'T', 'cuit' => '20304050608',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $this->actingAs($cli);
        $this->vidrio('V1', 'VIDRIO 9D IPH 15');   // sin color → colorLabel "Único"

        // Los vidrios no tienen color: no se muestra "Único" como ruido.
        Livewire::test(PedidoRapido::class, ['familia' => 'vidrios-9d'])
            ->assertDontSee('Único');
    }

    public function test_el_hero_permite_ampliar_la_foto_con_zoom(): void
    {
        // La foto grande de muestra abre el visor de zoom (estilo Mercado Libre).
        $this->funda('F1', 'SILICON CASE IPH 15', 'SILICON CASE');

        Livewire::test(PedidoRapido::class, ['familia' => 'silicon-case'])
            ->assertSee('zoom-open', false);
    }

    public function test_familia_inexistente_da_404(): void
    {
        $this->vidrio('V1', 'VIDRIO 9D IPH 15');
        Livewire::test(PedidoRapido::class, ['familia' => 'no-existe'])->assertStatus(404);
    }

    public function test_agregar_masivo_desde_pedido_rapido(): void
    {
        $cli = Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'T', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $this->actingAs($cli);
        $this->vidrio('V1', 'VIDRIO 9D IPH 15');
        $this->vidrio('V2', 'VIDRIO 9D SM A06');
        Carrito::vaciar();

        Livewire::test(PedidoRapido::class, ['familia' => 'vidrios-9d'])
            ->call('agregarVarios', ['V1' => 10, 'V2' => 5]);

        $this->assertSame(15, Carrito::cantidadTotal());
    }
}

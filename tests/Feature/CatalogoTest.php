<?php

namespace Tests\Feature;

use App\Livewire\Catalogo;
use App\Models\Cliente;
use App\Models\Producto;
use App\Support\Carrito;
use App\Support\Categoria;
use App\Support\Dolar;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $desc, string $rubro, float $usd = 1.0, int $stock = 10): Producto
    {
        $sep = Variante::separar($desc);
        $cat = Categoria::de($rubro);
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => $rubro,
            'categoria' => $cat,
            'subcategoria' => Categoria::subDe($cat, $rubro, $desc),
            'grupo' => mb_strtoupper($rubro) . '||' . mb_strtoupper($sep['base']),
            'color' => $sep['color'],
            'precio_usd' => $usd, 'stock' => $stock,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    private function cliente(): Cliente
    {
        return Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'TEST', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    public function test_categoria_mapea_rubros_por_patron(): void
    {
        $this->assertSame('fundas', Categoria::de('SILICON CASE'));
        $this->assertSame('fundas', Categoria::de('MAGSAFE CRYSTAL COLOR CASE'));
        $this->assertSame('vidrios', Categoria::de('VIDRIOS 9D'));
        $this->assertSame('agendas', Categoria::de('AGENDA ECO 5'));
        $this->assertSame('cables', Categoria::de('CABLES DE DATOS'));
        $this->assertSame('cables', Categoria::de('CABLE MALLADO PREMIUM'));
        $this->assertSame('adaptadores', Categoria::de('CONECTORES'));
        $this->assertSame('cargadores', Categoria::de('CARGADOR 12 V FAST'));
        $this->assertSame('audio', Categoria::de('AURICULARES'));
        $this->assertSame('soportes', Categoria::de('SOPORTE PARA MESA M2'));
        $this->assertSame('accesorios', Categoria::de('ANILLOS'));
    }

    public function test_buscador_expande_sinonimos_de_marca(): void
    {
        $this->producto('SC1', 'CASE SM A06 NEGRO', 'SILICON CASE');
        $this->producto('SC2', 'CASE IPH 15 PRO', 'SILICON CASE');
        $this->producto('SC3', 'CASE SMG A06 AZUL', 'SILICON CASE');

        $q = Producto::query();
        \App\Support\Buscador::aplicar($q, 'samsung a06');
        $codigos = $q->pluck('codigo')->all();

        $this->assertContains('SC1', $codigos);   // SM A06
        $this->assertContains('SC3', $codigos);   // SMG A06
        $this->assertNotContains('SC2', $codigos); // iPhone, no es A06
    }

    public function test_carrito_suma_unidades_y_total(): void
    {
        Carrito::vaciar();
        $this->producto('AN82', 'ANILLO', 'ANILLOS', usd: 2.0);
        Carrito::agregar('AN82');
        Carrito::agregar('AN82');

        $this->assertSame(2, Carrito::cantidadTotal());
        $this->assertSame(2 * 2 * Dolar::venta(), Carrito::total());
    }

    public function test_invitado_ve_precios(): void
    {
        // Retail (decisión Federico 2026-07-03): el catálogo es PÚBLICO — precios
        // visibles sin login; identificarse recién al confirmar el pedido.
        $p = $this->producto('SC1', 'CASE SM A06', 'SILICON CASE', usd: 1.0);

        Livewire::test(Catalogo::class)
            ->assertSee(number_format($p->precioPesos(), 0, ',', '.'))
            ->assertSee('Precio sin imp');
    }

    public function test_cliente_logueado_ve_precio_y_leyenda_legal(): void
    {
        $this->actingAs($this->cliente());
        $p = $this->producto('SC1', 'CASE SM A06', 'SILICON CASE', usd: 1.0);

        Livewire::test(Catalogo::class)
            ->assertSee(number_format($p->precioPesos(), 0, ',', '.'))
            ->assertSee('Precio sin imp');
    }

    public function test_agregar_como_invitado_suma_al_carrito(): void
    {
        // Retail: el carrito es de sesión y NO exige login (se pide al confirmar).
        Carrito::vaciar();
        $this->producto('SC1', 'CASE', 'SILICON CASE');

        Livewire::test(Catalogo::class)
            ->call('agregar', 'SC1')
            ->assertDispatched('carrito-actualizado');

        $this->assertSame(1, Carrito::cantidadTotal());
    }

    public function test_agregar_logueado_suma_al_carrito(): void
    {
        Carrito::vaciar();
        $this->actingAs($this->cliente());
        $this->producto('SC1', 'CASE', 'SILICON CASE');

        Livewire::test(Catalogo::class)
            ->call('agregar', 'SC1')
            ->assertDispatched('carrito-actualizado');

        $this->assertSame(1, Carrito::cantidadTotal());
    }

    public function test_variantes_de_color_se_agrupan_en_una_tarjeta(): void
    {
        // 3 colores del mismo producto + 1 producto distinto = 2 grupos.
        $this->producto('SC1', 'SILICON CASE IPH 11 NEGRO', 'SILICON CASE');
        $this->producto('SC2', 'SILICON CASE IPH 11 BLANCO', 'SILICON CASE');
        $this->producto('SC3', 'SILICON CASE IPH 11 ROJO', 'SILICON CASE');
        $this->producto('V1', 'VIDRIO 9D IPH 11', 'VIDRIOS 9D');

        $grupos = Livewire::test(Catalogo::class)->viewData('grupos');
        $this->assertSame(2, $grupos->total());

        // El grupo del case agrupa las 3 variantes de color.
        $variantes = Livewire::test(Catalogo::class)->viewData('variantes');
        $claveCase = 'SILICON CASE||SILICON CASE IPH 11';
        $this->assertCount(3, $variantes[$claveCase]);
    }

    public function test_tarjeta_expone_la_foto_de_cada_color(): void
    {
        // Cada color es un artículo con su propia foto → la tarjeta debe llevar
        // todas al front (en el x-data) para poder rotarlas al hover/click.
        $n = $this->producto('AU1', 'AURICULAR ECO NEGRO', 'AURICULARES');
        $n->update(['foto' => 'productos/au1.webp']);
        $b = $this->producto('AU2', 'AURICULAR ECO BLANCO', 'AURICULARES');
        $b->update(['foto' => 'productos/au2.webp']);

        // El x-data serializa la URL con JSON (las barras van escapadas), así que
        // se busca por el nombre de archivo de cada foto.
        Livewire::test(Catalogo::class)
            ->set('categoria', 'audio')
            ->assertSee('au1.webp')
            ->assertSee('au2.webp');
    }

    public function test_la_foto_de_la_tarjeta_permite_ampliar_con_zoom(): void
    {
        // La foto de cualquier producto del catálogo abre el visor de zoom global.
        $n = $this->producto('AU1', 'AURICULAR ECO NEGRO', 'AURICULARES');
        $n->update(['foto' => 'productos/au1.webp']);

        Livewire::test(Catalogo::class)
            ->set('categoria', 'audio')
            ->assertSee('zoom-open', false);
    }

    public function test_agregar_varios_cantidades_por_color(): void
    {
        Carrito::vaciar();
        $this->actingAs($this->cliente());
        $this->producto('SC1', 'SILICON CASE IPH 11 NEGRO', 'SILICON CASE');
        $this->producto('SC2', 'SILICON CASE IPH 11 BLANCO', 'SILICON CASE');

        Livewire::test(Catalogo::class)
            ->call('agregarVarios', ['SC1' => 3, 'SC2' => 5])
            ->assertDispatched('carrito-actualizado');

        $this->assertSame(8, Carrito::cantidadTotal());
        $this->assertSame(3, Carrito::items()['SC1']);
        $this->assertSame(5, Carrito::items()['SC2']);
    }

    public function test_agregar_varios_ignora_invalidos_y_ceros(): void
    {
        Carrito::vaciar();
        $this->actingAs($this->cliente());
        $this->producto('SC1', 'CASE NEGRO', 'SILICON CASE');

        Livewire::test(Catalogo::class)
            ->call('agregarVarios', ['SC1' => 2, 'NOEXISTE' => 4, 'SC1B' => 0]);

        $this->assertSame(2, Carrito::cantidadTotal());
    }

    public function test_busqueda_en_vivo_por_evento(): void
    {
        $this->producto('SC1', 'CASE SM A06', 'SILICON CASE');
        $this->producto('V1', 'VIDRIO IPH 11', 'VIDRIOS 9D');

        Livewire::test(Catalogo::class)
            ->dispatch('buscar', termino: 'a06')
            ->assertSee('Case Samsung A06')
            ->assertDontSee('Vidrio iPhone 11');
    }

    public function test_nombre_comercial_legible(): void
    {
        $this->assertSame('Agenda Eco 5 Motorola E14', \App\Support\NombreComercial::de('agendas', 'ECO 5 MT E14'));
        $this->assertSame('Vidrio 9D iPhone 11', \App\Support\NombreComercial::de('vidrios', 'VID 9D IPH 11'));
        // Si ya dice el tipo (Case), no antepone prefijo y mantiene el modelo.
        $this->assertSame('Silicona Case iPhone 11', \App\Support\NombreComercial::de('fundas', 'SILICON CASE IPH 11'));
        // En cables "MT" = metro, NO Motorola (la marca está sobrecargada con la unidad).
        $this->assertSame('Cable Tipo C Tipo C 1 MT Negro', \App\Support\NombreComercial::de('cables', 'CABLE TIPO C TIPO C 1 MT NEGRO'));
        // Pero en agendas "MT" sí es Motorola.
        $this->assertSame('Agenda Eco 5 Motorola E14', \App\Support\NombreComercial::de('agendas', 'ECO 5 MT E14'));
    }

    public function test_filtro_por_categoria(): void
    {
        // Categorías en modo tarjeta-por-grupo (vidrios/agendas/fundas/cables van en modo familia).
        $this->producto('AU1', 'AURICULAR ECO NEGRO', 'AURICULARES'); // audio
        $this->producto('SP1', 'SOPORTE PARA MESA M2', 'SOPORTES');   // soportes

        $c = Livewire::test(Catalogo::class)->set('categoria', 'audio');
        $this->assertFalse($c->viewData('familiaMode'));
        $this->assertCount(1, $c->viewData('grupos'));
        $this->assertStringContainsString('AURICULAR', $c->viewData('grupos')->first()->grupo);

        $c->set('categoria', 'soportes');
        $this->assertCount(1, $c->viewData('grupos'));
        $this->assertStringContainsString('SOPORTE', $c->viewData('grupos')->first()->grupo);
    }

    public function test_subcategoria_filtra_dentro_de_fundas(): void
    {
        $this->producto('SC1', 'SILICON CASE A06', 'SILICON CASE');   // fundas/silicona
        $this->producto('MG1', 'MAGSAFE CASE A06', 'MAGSAFE CASE');   // fundas/magsafe

        // Fundas va en modo familia: una tarjeta por rubro. El 2º nivel sigue filtrando.
        $c = Livewire::test(Catalogo::class)->set('categoria', 'fundas');
        $this->assertTrue($c->viewData('familiaMode'));
        $this->assertEqualsCanonicalizing(
            ['SILICON CASE', 'MAGSAFE CASE'],
            $c->viewData('familias')->pluck('rubro')->all()
        );

        // Con sub=silicona: solo la familia de silicona.
        $c->call('filtrarSub', 'silicona');
        $this->assertSame(['SILICON CASE'], $c->viewData('familias')->pluck('rubro')->all());
    }

    public function test_cambiar_categoria_limpia_subcategoria(): void
    {
        $this->producto('SC1', 'SILICON CASE A06', 'SILICON CASE');

        $c = Livewire::test(Catalogo::class)
            ->set('categoria', 'fundas')
            ->call('filtrarSub', 'silicona')
            ->assertSet('subcategoria', 'silicona')
            ->call('filtrarCategoria', 'vidrios')
            ->assertSet('subcategoria', '');
    }

    /** Los cables se separan por TIPO de conector (vive en la descripción, no en el rubro). */
    public function test_subcategoria_clasifica_cables_por_tipo(): void
    {
        $rubro = 'CABLES DE DATOS';
        $this->assertSame('tipo_c',   Categoria::subDe('cables', $rubro, 'CABLE TIPO C 1 METRO NEGRO'));
        $this->assertSame('tipo_c_c', Categoria::subDe('cables', $rubro, 'CABLE TIPO C/TIPO C 1 MT NEGRO'));
        $this->assertSame('tipo_c_c', Categoria::subDe('cables', $rubro, 'TIPO C A C 1 MT BLAN C/CAJ 3A'));
        $this->assertSame('microusb', Categoria::subDe('cables', 'CABLE MALLADO PREMIUM', 'CABLE MICROUSB MALLA M4 ROJO'));
        $this->assertSame('iphone',   Categoria::subDe('cables', $rubro, 'CABLE IPHONE 15 TIPO C'));
        $this->assertSame('iphone',   Categoria::subDe('cables', $rubro, 'CABLE IPHONE 7 CALIDAD PREMIUM'));
    }

    /** Override por código: la descripción no dice el tipo, pero sabemos que es MicroUSB. */
    public function test_subcategoria_override_por_codigo(): void
    {
        // Sin override caería en 'otras' (la descripción no menciona el conector).
        $this->assertSame('otras',    Categoria::subDe('cables', 'CABLES DE DATOS', 'CABLE TELA CAMUFLADO AZUL'));
        $this->assertSame('microusb', Categoria::subDe('cables', 'CABLES DE DATOS', 'CABLE TELA CAMUFLADO AZUL', 'CD78'));
        $this->assertSame('microusb', \App\Support\Atributos::derivar('CABLES DE DATOS', 'CABLE TELA CAMUFLADO AZUL', 'CD78')['subcategoria']);
    }

    /** Los adaptadores se separan en OTG / audio / micro-tipo C. */
    public function test_subcategoria_clasifica_adaptadores_por_tipo(): void
    {
        $rubro = 'CONECTORES';
        $this->assertSame('otg',   Categoria::subDe('adaptadores', $rubro, 'OTG TIPO C NEGRO'));
        $this->assertSame('otg',   Categoria::subDe('adaptadores', $rubro, 'OTG MICRO USB ROSA'));
        $this->assertSame('audio', Categoria::subDe('adaptadores', $rubro, 'ADAPT AUD TC/3.5MM M1 SM M1'));
        $this->assertSame('audio', Categoria::subDe('adaptadores', $rubro, 'DIVISOR 3.5MM 1 A 2'));
        $this->assertSame('adapt', Categoria::subDe('adaptadores', $rubro, 'ADAPT MICROUSB A TIPO C NEGRO'));
    }

    /** Cables ya NO es pedido rápido: va en grilla y el 2º nivel (Tipo C…) filtra los grupos. */
    public function test_cables_modo_grilla_y_filtra_por_subcategoria(): void
    {
        $this->producto('C1', 'CABLE TIPO C 1 METRO NEGRO', 'CABLES DE DATOS');
        $this->producto('C2', 'CABLE MICROUSB 1M BL', 'CABLES DE DATOS');

        $c = Livewire::test(Catalogo::class)->set('categoria', 'cables');
        $this->assertFalse($c->viewData('familiaMode'));
        // Aparecen las dos subcategorías con productos.
        $this->assertEqualsCanonicalizing(
            ['tipo_c', 'microusb'],
            $c->viewData('subcategorias')->pluck('clave')->all()
        );
        // Con sub=tipo_c: solo el grupo del cable Tipo C.
        $c->call('filtrarSub', 'tipo_c');
        $this->assertCount(1, $c->viewData('grupos'));
        $this->assertStringContainsString('TIPO C', $c->viewData('grupos')->first()->grupo);
    }
}

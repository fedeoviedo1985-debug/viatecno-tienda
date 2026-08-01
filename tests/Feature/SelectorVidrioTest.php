<?php

namespace Tests\Feature;

use App\Livewire\Catalogo;
use App\Models\Ajuste;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Carrito;
use App\Support\Pedidos;
use App\Support\SelectorVidrio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

// Selector de MODELO del vidrio templado genérico (código 1): el cliente elige su
// modelo (obligatorio), varios modelos conviven en el carrito y el modelo viaja al
// pedido. El artículo sigue siendo un solo código; la "variante" es el modelo.
class SelectorVidrioTest extends TestCase
{
    use RefreshDatabase;

    private const COD = '0000000000001';

    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Ajustes::olvidar();
    }

    private function ajuste(string $clave, string $valor): void
    {
        Ajuste::updateOrCreate(['clave' => $clave], ['valor' => $valor, 'tipo' => 'text', 'grupo' => 'test', 'etiqueta' => $clave]);
        \App\Support\Ajustes::olvidar();
    }

    private function configurarSelector(): void
    {
        $this->ajuste('selector_vidrio_activo', '1');
        $this->ajuste('selector_vidrio_codigo', self::COD);
        $this->ajuste('selector_vidrio_modelos', "Samsung: A54, A55\niPhone: 13, 14");
    }

    private function vidrio(): Producto
    {
        return Producto::create([
            'codigo' => self::COD, 'descripcion' => 'VIDRIO TEMPLADO', 'rubro' => 'VIDRIOS',
            'categoria' => 'accesorios', 'subcategoria' => '', 'grupo' => 'V', 'color' => null,
            'precio_usd' => 0, 'precio_pesos' => 3000, 'stock' => 999999,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    private function cliente(): Cliente
    {
        $c = Cliente::create([
            'cod_client' => 'W00001', 'razon_social' => 'ANA PÉREZ', 'cuit' => '',
            'password' => 'x', 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true, 'es_retail' => true,
        ]);
        $this->actingAs($c);

        return $c;
    }

    public function test_activo_para_solo_el_codigo_configurado(): void
    {
        $this->configurarSelector();
        $this->assertTrue(SelectorVidrio::activoPara(self::COD));
        $this->assertFalse(SelectorVidrio::activoPara('OTRO'));
    }

    public function test_modelos_se_parsean_agrupados_por_marca(): void
    {
        $this->configurarSelector();
        $modelos = SelectorVidrio::modelos();
        $this->assertSame(['Samsung' => ['A54', 'A55'], 'iPhone' => ['13', '14']], $modelos);
        $this->assertSame('iPhone 13', SelectorVidrio::etiqueta('iPhone', '13'));
    }

    public function test_validar_acepta_lo_de_la_lista_y_el_fallback_y_rechaza_lo_trucho(): void
    {
        $this->configurarSelector();
        $this->assertSame('Samsung A54', SelectorVidrio::validar('Samsung A54'));
        $this->assertSame(SelectorVidrio::FALLBACK, SelectorVidrio::validar(SelectorVidrio::FALLBACK));
        $this->assertNull(SelectorVidrio::validar(''));
        $this->assertNull(SelectorVidrio::validar('Samsung Z999'));   // no está en la lista
    }

    public function test_dos_modelos_del_mismo_vidrio_conviven_en_el_carrito(): void
    {
        $this->configurarSelector();
        $this->vidrio();
        $this->cliente();
        Carrito::vaciar();

        Livewire::test(Catalogo::class)->call('agregarModelo', self::COD, 'Samsung A54');
        Livewire::test(Catalogo::class)->call('agregarModelo', self::COD, 'iPhone 13', 2);

        $lineas = Carrito::lineas();
        $this->assertCount(2, $lineas);
        $variantes = $lineas->pluck('variante')->sort()->values()->all();
        $this->assertSame(['Samsung A54', 'iPhone 13'], $variantes);
        $this->assertSame(3, Carrito::cantidadTotal());   // 1 + 2
    }

    public function test_el_modelo_es_obligatorio_y_validado_en_el_servidor(): void
    {
        $this->configurarSelector();
        $this->vidrio();
        $this->cliente();
        Carrito::vaciar();

        // Sin modelo, o con un modelo que no está en la lista: NO agrega nada.
        Livewire::test(Catalogo::class)->call('agregarModelo', self::COD, '');
        Livewire::test(Catalogo::class)->call('agregarModelo', self::COD, 'Samsung Z999');

        $this->assertSame(0, Carrito::cantidadTotal());
    }

    public function test_el_pedido_guarda_el_modelo_elegido(): void
    {
        $this->configurarSelector();
        $this->vidrio();
        $cliente = $this->cliente();
        Carrito::vaciar();
        Carrito::quitarCupon();

        Carrito::agregar(self::COD, 1, 'Samsung A54');
        Carrito::agregar(self::COD, 1, 'iPhone 13');

        $pedido = Pedidos::confirmar($cliente);

        $this->assertInstanceOf(Pedido::class, $pedido);
        $lineas = $pedido->lineas()->get();
        $this->assertCount(2, $lineas);
        $this->assertEqualsCanonicalizing(
            ['Samsung A54', 'iPhone 13'],
            $lineas->pluck('variante')->all()
        );
        // El código sigue siendo el genérico en ambas líneas.
        $this->assertSame([self::COD, self::COD], $lineas->pluck('codigo')->all());
    }
}

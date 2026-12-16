<?php

namespace Tests\Feature;

use App\Livewire\CarritoPedido;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Arca\Facturador;
use App\Support\Carrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

// ARCA exige identificar al consumidor final desde config('arca.monto_identificacion'):
// el checkout pide el DNI solo desde ese monto y la factura sale con DocTipo 96.
class CheckoutDniTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Ajustes::olvidar();
        // Umbral bajo para el test: carrito de $20.000.
        config(['arca.monto_identificacion' => 15000, 'arca.habilitado' => true, 'arca.cuit' => '30715452134', 'arca.pto_vta' => 9]);

        $this->actingAs(Cliente::create([
            'cod_client' => 'W00001', 'razon_social' => 'ANA PÉREZ', 'cuit' => '',
            'password' => 'x', 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true, 'es_retail' => true,
        ]));
        Producto::create([
            'codigo' => 'SC1', 'descripcion' => 'PARLANTE JBL', 'rubro' => 'PARLANTES',
            'categoria' => 'audio', 'subcategoria' => '', 'grupo' => 'G', 'color' => null,
            'precio_usd' => 0, 'precio_pesos' => 10000, 'stock' => 5,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
        Carrito::vaciar();
        Carrito::quitarCupon();
        Carrito::agregar('SC1', 2);   // $20.000
    }

    public function test_sobre_el_monto_sin_dni_no_confirma(): void
    {
        Livewire::test(CarritoPedido::class)
            ->assertSee('DNI del comprador')
            ->call('confirmar')
            ->assertHasErrors(['dni']);

        $this->assertSame(0, Pedido::count());
    }

    public function test_dni_invalido_no_confirma(): void
    {
        Livewire::test(CarritoPedido::class)->set('dni', '123')->call('confirmar')->assertHasErrors(['dni']);

        $this->assertSame(0, Pedido::count());
    }

    public function test_con_dni_confirma_y_la_factura_lo_lleva(): void
    {
        Livewire::test(CarritoPedido::class)->set('dni', '30.123.456')->call('confirmar')->assertHasNoErrors();

        $p = Pedido::first();
        $this->assertSame('30123456', $p->dni);

        $p->forceFill(['pagado_at' => now()])->save();   // el hook del modelo crea la factura
        $f = Factura::where('pedido_id', $p->id)->first();
        $this->assertSame(96, (int) $f->doc_tipo);
        $this->assertSame('30123456', $f->doc_nro);
    }

    public function test_bajo_el_monto_no_pide_dni_y_factura_anonima(): void
    {
        config(['arca.monto_identificacion' => 10000000]);

        Livewire::test(CarritoPedido::class)
            ->assertDontSee('DNI del comprador')
            ->call('confirmar')->assertHasNoErrors();

        $p = Pedido::first();
        $this->assertNull($p->dni);
        $p->forceFill(['pagado_at' => now()])->save();
        $f = Factura::where('pedido_id', $p->id)->first();
        $this->assertSame(99, (int) $f->doc_tipo);
        $this->assertSame('0', $f->doc_nro);
    }

    public function test_el_servidor_exige_el_dni_aunque_se_saltee_el_front(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        \App\Support\Pedidos::confirmar(auth()->user(), 'transferencia');
    }
}

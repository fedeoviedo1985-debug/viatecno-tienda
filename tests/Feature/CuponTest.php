<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Producto;
use App\Models\User;
use App\Support\Carrito;
use App\Support\Pedidos;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CuponTest extends TestCase
{
    use RefreshDatabase;

    public function test_monto_minimo_y_descuento(): void
    {
        $c = Cupon::create(['codigo' => 'PROMO10', 'porcentaje' => 10, 'monto_minimo' => 10000, 'activo' => true]);

        $this->assertNotNull($c->motivoNoAplica(5000));   // no llega al mínimo
        $this->assertTrue($c->aplica(20000));
        $this->assertSame(2000, $c->descuento(20000));    // 10% de 20.000
    }

    public function test_no_aplica_vencido_ni_sin_usos(): void
    {
        $vencido = Cupon::create(['codigo' => 'VIEJO', 'porcentaje' => 10, 'activo' => true, 'hasta' => Carbon::yesterday()]);
        $this->assertFalse($vencido->aplica(99999));

        $agotado = Cupon::create(['codigo' => 'AGOTADO', 'porcentaje' => 10, 'activo' => true, 'usos_max' => 1, 'usos' => 1]);
        $this->assertFalse($agotado->aplica(99999));
    }

    public function test_envio_gratis_sin_porcentaje(): void
    {
        $c = Cupon::create(['codigo' => 'ENVIOGRATIS', 'porcentaje' => 0, 'envio_gratis' => true, 'activo' => true]);
        $this->assertTrue($c->aplica(5000));
        $this->assertSame(0, $c->descuento(5000));
        $this->assertTrue($c->envio_gratis);
    }

    public function test_buscar_es_case_insensitive(): void
    {
        Cupon::create(['codigo' => 'PROMO10', 'porcentaje' => 10, 'activo' => true]);
        $this->assertNotNull(Cupon::buscar('promo10'));
    }

    public function test_ruta_cupones_solo_dev_y_ceo(): void
    {
        $mk = fn ($rol, $cod = null) => User::create(['name' => 'X', 'email' => uniqid().'@t.com', 'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);

        $this->actingAs($mk('vendedor', '02'), 'staff')->get(route('gestion.cupones'))->assertForbidden();
        $this->actingAs($mk('ceo'), 'staff')->get(route('gestion.cupones'))->assertOk();
        $this->actingAs($mk('dev'), 'staff')->get(route('gestion.cupones'))->assertOk();
    }

    public function test_confirmar_pedido_aplica_y_consume_cupon(): void
    {
        $cliente = Cliente::create(['cod_client' => '00001', 'razon_social' => 'CLI', 'cuit' => '20111',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
        Producto::create(['codigo' => 'P1', 'descripcion' => 'ART', 'rubro' => 'CABLES', 'categoria' => 'cables',
            'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '', 'precio_usd' => 100, 'stock' => 10,
            'disponibilidad' => 'disponible', 'activo' => true]);
        $cupon = Cupon::create(['codigo' => 'PROMO10', 'porcentaje' => 10, 'monto_minimo' => 0, 'envio_gratis' => true, 'activo' => true]);

        Carrito::agregar('P1', 2);
        Carrito::aplicarCupon('PROMO10');

        $pedido = Pedidos::confirmar($cliente);

        $this->assertNotNull($pedido);
        $this->assertSame('PROMO10', $pedido->cupon_codigo);
        $this->assertGreaterThan(0, $pedido->descuento);
        $this->assertTrue((bool) $pedido->envio_gratis);
        $this->assertSame(1, $cupon->fresh()->usos);
        // total = subtotal - descuento, y el descuento es el 10% del subtotal.
        $subtotal = $pedido->total + $pedido->descuento;
        $this->assertSame((int) round($subtotal * 0.10), $pedido->descuento);
    }

    public function test_cupon_agotado_a_ultimo_momento_no_pasa_usos_max(): void
    {
        $cliente = Cliente::create(['cod_client' => '00002', 'razon_social' => 'CLI', 'cuit' => '20112',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
        Producto::create(['codigo' => 'P2', 'descripcion' => 'ART', 'rubro' => 'CABLES', 'categoria' => 'cables',
            'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '', 'precio_usd' => 100, 'stock' => 10,
            'disponibilidad' => 'disponible', 'activo' => true]);
        $cupon = Cupon::create(['codigo' => 'UNICO', 'porcentaje' => 10, 'monto_minimo' => 0, 'usos_max' => 1, 'usos' => 0, 'activo' => true]);

        Carrito::agregar('P2', 1);
        Carrito::aplicarCupon('UNICO');
        // Otro pedido consumió el último uso JUSTO antes de confirmar (simula la carrera).
        $cupon->update(['usos' => 1]);

        $pedido = Pedidos::confirmar($cliente);

        // El pedido se crea igual, pero SIN cupón (degradación), y usos NO pasa el límite.
        $this->assertNotNull($pedido);
        $this->assertNull($pedido->cupon_codigo);
        $this->assertSame(0, (int) $pedido->descuento);
        $this->assertSame(1, $cupon->fresh()->usos);
    }
}

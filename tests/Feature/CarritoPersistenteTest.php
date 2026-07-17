<?php

namespace Tests\Feature;

use App\Models\CarritoItem;
use App\Models\Cliente;
use App\Models\Producto;
use App\Support\Carrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

// Carrito PERSISTENTE: con cliente logueado vive en la base (sobrevive a la sesión);
// como invitado, en la sesión; al loguearse se fusiona. Avisa cambios sin tocar nada.
class CarritoPersistenteTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod = 'W00001'): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => 'ANA PÉREZ', 'cuit' => '',
            'password' => 'x', 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true, 'es_retail' => true,
        ]);
    }

    private function producto(string $codigo = 'SC1', int $pesos = 10000): Producto
    {
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => 'PARLANTE JBL', 'rubro' => 'PARLANTES',
            'categoria' => 'audio', 'subcategoria' => '', 'grupo' => 'G', 'color' => null,
            'precio_usd' => 0, 'precio_pesos' => $pesos, 'stock' => 5,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_carrito_de_cliente_logueado_vive_en_la_base(): void
    {
        $cliente = $this->cliente();
        $this->producto();
        $this->actingAs($cliente);

        Carrito::agregar('SC1', 3);

        // Quedó en la base, colgado del cliente (no en la sesión).
        $this->assertDatabaseHas('carrito_items', ['cliente_id' => $cliente->id, 'codigo' => 'SC1', 'cantidad' => 3]);
        $this->assertSame(3, CarritoItem::where('cliente_id', $cliente->id)->value('cantidad'));
    }

    public function test_sobrevive_a_que_caduque_la_sesion(): void
    {
        $cliente = $this->cliente();
        $this->producto();
        $this->actingAs($cliente);
        Carrito::agregar('SC1', 2);

        // Simulamos que caduca la sesión: se vacía. El cliente sigue logueado ("recordarme").
        Session::flush();

        // El carrito NO se perdió: sigue en la base.
        $this->assertSame(2, Carrito::cantidadTotal());
        $this->assertSame(['SC1' => 2], Carrito::items());
    }

    public function test_invitado_usa_la_sesion(): void
    {
        $this->producto();

        Carrito::agregar('SC1', 2);   // sin login

        $this->assertSame(2, Carrito::cantidadTotal());
        $this->assertDatabaseCount('carrito_items', 0);   // nada en la base
    }

    public function test_al_loguearse_se_fusiona_el_carrito_de_invitado(): void
    {
        $cliente = $this->cliente();
        $this->producto('SC1');
        $this->producto('SC2', 5000);

        // Arma como invitado (sesión).
        Carrito::agregar('SC1', 2);
        Carrito::agregar('SC2', 1);
        $this->assertDatabaseCount('carrito_items', 0);

        // Inicia sesión: al primer acceso, se fusiona a la base y se limpia la sesión.
        $this->actingAs($cliente);
        $items = Carrito::items();

        $this->assertSame(['SC1' => 2, 'SC2' => 1], $items);
        $this->assertDatabaseHas('carrito_items', ['cliente_id' => $cliente->id, 'codigo' => 'SC1', 'cantidad' => 2]);
        $this->assertNull(Session::get('carrito'));   // la sesión quedó limpia
    }

    public function test_fusion_suma_a_lo_ya_guardado(): void
    {
        $cliente = $this->cliente();
        $this->producto('SC1');

        // Ya tenía 4 guardados de antes (otro dispositivo).
        $this->actingAs($cliente);
        Carrito::agregar('SC1', 4);

        // Simula sesión de invitado nueva con 2 más y re-login.
        auth()->guard('web')->logout();
        Carrito::agregar('SC1', 2);   // invitado → sesión
        $this->actingAs($cliente);

        $this->assertSame(6, Carrito::cantidadTotal());   // 4 + 2
    }

    public function test_avisa_precio_cambiado_sin_tocar_el_carrito(): void
    {
        $cliente = $this->cliente();
        $p = $this->producto('SC1', 10000);
        $this->actingAs($cliente);
        Carrito::agregar('SC1', 1);   // precio_ref = 10000

        // Cambia el precio de lista mientras el carrito esperaba.
        $p->update(['precio_pesos' => 12000]);

        $linea = Carrito::lineas()->first();
        $this->assertTrue($linea['precio_cambiado']);
        $this->assertSame(10000, $linea['precio_anterior']);
        $this->assertSame(12000, $linea['subtotal']);   // el subtotal usa el precio actual
        // No se tocó la cantidad ni se quitó nada.
        $this->assertSame(1, $linea['cantidad']);
    }

    public function test_avisa_sin_stock_sin_quitar(): void
    {
        $cliente = $this->cliente();
        $p = $this->producto('SC1');
        $this->actingAs($cliente);
        Carrito::agregar('SC1', 1);

        $p->update(['disponibilidad' => 'sin_stock']);

        $linea = Carrito::lineas()->first();
        $this->assertTrue($linea['sin_stock']);
        $this->assertSame(1, $linea['cantidad']);   // sigue ahí; lo decide el cliente
    }

    public function test_vaciar_limpia_base_y_cupon(): void
    {
        $cliente = $this->cliente();
        $this->producto();
        $this->actingAs($cliente);
        Carrito::agregar('SC1', 2);
        Carrito::aplicarCupon('PROMO');

        Carrito::vaciar();

        $this->assertDatabaseCount('carrito_items', 0);
        $this->assertNull($cliente->fresh()->carrito_cupon);
        $this->assertNull(Carrito::cuponCodigo());
    }
}

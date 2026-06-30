<?php

namespace Tests\Feature;

use App\Livewire\CarritoPedido;
use App\Livewire\GestionClientes;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Support\Carrito;
use App\Support\Pedidos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Circuito de compra (CLIENTES.md) — Fase 1: método de pago + nota + Cuenta Corriente.
class CircuitoCompraTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(array $extra = []): Cliente
    {
        return Cliente::create(array_merge([
            'cod_client' => '00001', 'razon_social' => 'CLI', 'cuit' => '20111',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ], $extra));
    }

    private function producto(): void
    {
        Producto::create(['codigo' => 'P1', 'descripcion' => 'ART', 'rubro' => 'CABLES', 'categoria' => 'cables',
            'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '', 'precio_usd' => 10, 'stock' => 10,
            'disponibilidad' => 'disponible', 'activo' => true]);
    }

    public function test_confirmar_guarda_metodo_y_nota(): void
    {
        $c = $this->cliente();
        $this->producto();
        Carrito::agregar('P1', 1);

        $pedido = Pedidos::confirmar($c, 'efectivo', 'Necesito factura anticipada para la retención');

        $this->assertSame('efectivo', $pedido->metodo_pago);
        $this->assertSame('Necesito factura anticipada para la retención', $pedido->nota);
    }

    public function test_cuenta_corriente_solo_si_esta_habilitada(): void
    {
        $this->producto();

        // Cliente SIN CC: si elige cuenta_corriente, cae a transferencia (no se confía en el front).
        $sinCC = $this->cliente();
        Carrito::agregar('P1', 1);
        $p1 = Pedidos::confirmar($sinCC, 'cuenta_corriente', '');
        $this->assertSame('transferencia', $p1->metodo_pago);

        // Cliente CON CC habilitada: sí queda cuenta_corriente.
        $conCC = $this->cliente(['cod_client' => '00002', 'cuit' => '20222', 'cc_habilitada' => true, 'cc_dias_max' => 60]);
        Carrito::agregar('P1', 1);
        $p2 = Pedidos::confirmar($conCC, 'cuenta_corriente', '');
        $this->assertSame('cuenta_corriente', $p2->metodo_pago);
    }

    public function test_staff_habilita_y_apaga_cuenta_corriente(): void
    {
        $c = $this->cliente();
        $dev = User::create(['name' => 'Dev', 'email' => 'dev@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);

        Livewire::actingAs($dev, 'staff')->test(GestionClientes::class)->call('setCuentaCorriente', $c->id, 90);
        $c->refresh();
        $this->assertTrue($c->cc_habilitada);
        $this->assertSame(90, $c->cc_dias_max);

        Livewire::actingAs($dev, 'staff')->test(GestionClientes::class)->call('setCuentaCorriente', $c->id, 0);
        $c->refresh();
        $this->assertFalse($c->cc_habilitada);
        $this->assertNull($c->cc_dias_max);
    }

    public function test_metodos_disponibles_segun_cc(): void
    {
        $conCC = $this->cliente(['cc_habilitada' => true, 'cc_dias_max' => 30]);
        $disp = Livewire::actingAs($conCC, 'web')->test(CarritoPedido::class)->instance()->metodosDisponibles();
        $this->assertArrayHasKey('cuenta_corriente', $disp);

        $sinCC = $this->cliente(['cod_client' => '00002', 'cuit' => '20222']);
        $disp2 = Livewire::actingAs($sinCC, 'web')->test(CarritoPedido::class)->instance()->metodosDisponibles();
        $this->assertArrayNotHasKey('cuenta_corriente', $disp2);
        $this->assertArrayHasKey('transferencia', $disp2);
    }
}

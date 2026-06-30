<?php

namespace Tests\Feature;

use App\Livewire\GestionPedidos;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GestionPedidosTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function pedido(string $estado = 'en_espera'): Pedido
    {
        $cli = Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'TEST', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        return Pedido::create([
            'numero' => 'P-00001', 'cliente_id' => $cli->id, 'cod_client' => $cli->cod_client,
            'razon_social' => 'TEST', 'dolar' => 1000, 'total' => 0, 'unidades' => 0, 'estado' => $estado,
        ]);
    }

    public function test_gestion_requiere_staff(): void
    {
        $this->get(route('gestion.pedidos'))->assertRedirect(route('gestion.login'));
    }

    public function test_dev_avanza_estado_y_marca_tiempos(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $pedido = $this->pedido('en_espera');

        $c = Livewire::test(GestionPedidos::class);

        $c->call('avanzar', $pedido->id);
        $pedido->refresh();
        $this->assertSame('en_armado', $pedido->estado);
        $this->assertNotNull($pedido->armado_inicio_at);

        $c->call('avanzar', $pedido->id);          // en_chequeo
        $c->call('avanzar', $pedido->id);          // listo
        $pedido->refresh();
        $this->assertSame('listo', $pedido->estado);
        $this->assertNotNull($pedido->armado_fin_at);

        // Sigue el flujo de entrega: listo → enviado → recibido.
        $c->call('avanzar', $pedido->id);          // enviado
        $c->call('avanzar', $pedido->id);          // recibido (último)
        $this->assertSame('recibido', $pedido->fresh()->estado);

        // Ya en el último estado: no avanza más.
        $c->call('avanzar', $pedido->id);
        $this->assertSame('recibido', $pedido->fresh()->estado);
    }

    public function test_staff_descarga_el_excel_de_cualquier_pedido(): void
    {
        $pedido = $this->pedido();
        $pedido->lineas()->create([
            'codigo' => 'SC1', 'descripcion' => 'SILICON CASE A06 NEGRO', 'rubro' => 'SILICON CASE',
            'color' => 'NEGRO', 'cantidad' => 3, 'precio_usd' => 1.0, 'precio_pesos' => 1450, 'subtotal' => 4350,
        ]);

        // Invitado al panel: no puede.
        $this->get(route('gestion.pedido.excel', $pedido))->assertRedirect(route('gestion.login'));

        // Staff: descarga OK aunque NO sea el dueño del pedido.
        $this->actingAs($this->dev(), 'staff')
            ->get(route('gestion.pedido.excel', $pedido))
            ->assertOk()
            ->assertDownload();
    }

    public function test_login_staff_redirige_segun_rol(): void
    {
        User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('secreto')]);

        Livewire::test(\App\Livewire\Auth\StaffLogin::class)
            ->set('email', 'dev@tecnocel.com.ar')
            ->set('password', 'secreto')
            ->call('login')
            ->assertRedirect(route('gestion.dashboard'));   // Dev/CEO → dashboard

        $this->assertTrue(auth('staff')->check());
    }
}

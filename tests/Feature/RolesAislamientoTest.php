<?php

namespace Tests\Feature;

use App\Livewire\Auth\StaffLogin;
use App\Livewire\GestionClientes;
use App\Livewire\GestionPedidos;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Aislamiento de datos por rol (Fase E) — el corazón de seguridad del proyecto.
// Verifica que el vendedor SOLO vea lo suyo y que CEO/vendedor no hagan acciones
// de admin, y que las rutas de admin estén gateadas a Dev.
class RolesAislamientoTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null, bool $activo = true): User
    {
        static $n = 0;
        $n++;
        return User::create([
            'name' => "Staff {$n}", 'email' => "s{$n}@tecnocel.com.ar",
            'rol' => $rol, 'cod_vended' => $cod, 'activo' => $activo, 'password' => Hash::make('clave123'),
        ]);
    }

    private function clienteCon(string $cod, string $codVended, string $razon): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => $razon, 'localidad' => 'MDP',
            'cuit' => '20'.$cod.'0000', 'cod_vended' => $codVended,
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    private function pedidoDe(Cliente $c, string $numero): Pedido
    {
        return Pedido::create([
            'numero' => $numero, 'cliente_id' => $c->id, 'cod_client' => $c->cod_client,
            'razon_social' => $c->razon_social, 'localidad' => $c->localidad,
            'dolar' => 1450, 'total' => 100000, 'unidades' => 10, 'estado' => 'en_espera',
        ]);
    }

    // --- Scoping de CLIENTES ---

    public function test_vendedor_ve_solo_sus_clientes(): void
    {
        $this->clienteCon('00001', '02', 'CLIENTE DEL DOS');
        $this->clienteCon('00002', '10', 'CLIENTE DEL DIEZ');

        $this->actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(GestionClientes::class)
            ->assertSee('CLIENTE DEL DOS')
            ->assertDontSee('CLIENTE DEL DIEZ');
    }

    public function test_ceo_y_dev_ven_todos_los_clientes(): void
    {
        $this->clienteCon('00001', '02', 'CLIENTE DEL DOS');
        $this->clienteCon('00002', '10', 'CLIENTE DEL DIEZ');

        foreach (['ceo' => null, 'dev' => null] as $rol => $cod) {
            $this->actingAs($this->staff($rol, $cod), 'staff');
            Livewire::test(GestionClientes::class)
                ->assertSee('CLIENTE DEL DOS')
                ->assertSee('CLIENTE DEL DIEZ');
        }
    }

    // --- Scoping de PEDIDOS ---

    public function test_vendedor_ve_solo_pedidos_de_sus_clientes(): void
    {
        $c2 = $this->clienteCon('00001', '02', 'CLIENTE DEL DOS');
        $c10 = $this->clienteCon('00002', '10', 'CLIENTE DEL DIEZ');
        $this->pedidoDe($c2, 'P-00001');
        $this->pedidoDe($c10, 'P-00002');

        $this->actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(GestionPedidos::class)
            ->assertSee('P-00001')
            ->assertDontSee('P-00002');
    }

    // --- Acciones de admin BLOQUEADAS para CEO y vendedor ---

    public function test_ceo_no_puede_avanzar_estado_de_pedido(): void
    {
        $c = $this->clienteCon('00001', '02', 'X');
        $p = $this->pedidoDe($c, 'P-00001');

        $this->actingAs($this->staff('ceo'), 'staff');
        Livewire::test(GestionPedidos::class)->call('avanzar', $p->id)->assertForbidden();

        $this->assertSame('en_espera', $p->fresh()->estado);   // no cambió
    }

    public function test_vendedor_no_puede_bloquear_cliente(): void
    {
        $c = $this->clienteCon('00001', '02', 'X');

        $this->actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(GestionClientes::class)->call('toggleAcceso', $c->id)->assertForbidden();

        $this->assertTrue($c->fresh()->autorizado_web);   // sigue habilitado
    }

    public function test_dev_si_puede_avanzar_estado(): void
    {
        $c = $this->clienteCon('00001', '02', 'X');
        $p = $this->pedidoDe($c, 'P-00001');

        $this->actingAs($this->staff('dev'), 'staff');
        Livewire::test(GestionPedidos::class)->call('avanzar', $p->id);

        $this->assertSame('en_armado', $p->fresh()->estado);
    }

    // --- Gateo de RUTAS de admin (solo Dev) ---

    public function test_rutas_admin_son_solo_dev(): void
    {
        $rutas = ['gestion.productos', 'gestion.contenido', 'gestion.banners', 'gestion.personal'];

        foreach (['ceo' => null, 'vendedor' => '02'] as $rol => $cod) {
            $u = $this->staff($rol, $cod);
            foreach ($rutas as $r) {
                $this->actingAs($u, 'staff')->get(route($r))->assertForbidden();
            }
        }

        // Dev sí entra.
        $dev = $this->staff('dev');
        foreach ($rutas as $r) {
            $this->actingAs($dev, 'staff')->get(route($r))->assertOk();
        }
    }

    public function test_pedidos_y_clientes_son_accesibles_a_todo_el_staff(): void
    {
        foreach (['dev' => null, 'ceo' => null, 'vendedor' => '02'] as $rol => $cod) {
            $u = $this->staff($rol, $cod);
            $this->actingAs($u, 'staff')->get(route('gestion.pedidos'))->assertOk();
            $this->actingAs($u, 'staff')->get(route('gestion.clientes'))->assertOk();
        }
    }

    // --- Login de staff inactivo ---

    public function test_staff_inactivo_no_puede_entrar(): void
    {
        $this->staff('vendedor', '02', activo: false);
        $email = User::where('activo', false)->first()->email;

        Livewire::test(StaffLogin::class)
            ->set('email', $email)
            ->set('password', 'clave123')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest('staff');
    }
}

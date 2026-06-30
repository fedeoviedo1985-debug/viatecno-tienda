<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LayoutMobileTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_ve_el_acceso_mobile(): void
    {
        $this->get('/')->assertOk()->assertSee('Ingresar');   // botón de login mobile
    }

    public function test_cliente_ve_su_menu_de_cuenta(): void
    {
        $cli = Cliente::create(['cod_client' => '00001', 'razon_social' => 'CLIENTE PRUEBA', 'cuit' => '20304050607',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);

        $this->actingAs($cli)->get('/')->assertOk()
            ->assertSee('Cliente Prueba')          // se ve quién es (Str::title)
            ->assertSee('Cliente N° 00001')        // y su número
            ->assertSee('Mi cuenta corriente');    // y el acceso (desktop + mobile)
    }

    public function test_staff_tiene_menu_mobile_en_el_panel(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'd@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);

        $this->actingAs($dev, 'staff')->get(route('gestion.pedidos'))->assertOk()
            ->assertSee('grid grid-cols-2', false)   // grilla del drawer mobile
            ->assertSee('Clientes')                  // links del panel
            ->assertSee('Cerrar sesión');            // logout del drawer
    }
}

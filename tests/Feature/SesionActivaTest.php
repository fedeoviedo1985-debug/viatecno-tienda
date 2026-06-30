<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Un cliente bloqueado o un staff desactivado con la sesión ya abierta debe quedar
// cortado en la request siguiente (no solo al loguear).
class SesionActivaTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(array $extra = []): Cliente
    {
        return Cliente::create(array_merge([
            'cod_client' => '00001', 'razon_social' => 'CLI', 'cuit' => '2000001',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true,
        ], $extra));
    }

    public function test_cliente_bloqueado_no_navega(): void
    {
        $this->actingAs($this->cliente(['autorizado_web' => false]), 'web')
            ->get('/mis-pedidos')
            ->assertRedirect(route('login'));
    }

    public function test_cliente_dado_de_baja_no_navega(): void
    {
        $this->actingAs($this->cliente(['habilitado' => false]), 'web')
            ->get('/mis-pedidos')
            ->assertRedirect(route('login'));
    }

    public function test_cliente_habilitado_navega(): void
    {
        $this->actingAs($this->cliente(), 'web')
            ->get('/mis-pedidos')
            ->assertOk();
    }

    public function test_staff_inactivo_no_opera(): void
    {
        $staff = User::create(['name' => 'X', 'email' => 'x@t.com', 'rol' => 'dev',
            'activo' => false, 'password' => Hash::make('x')]);

        $this->actingAs($staff, 'staff')
            ->get('/gestion/pedidos')
            ->assertRedirect(route('gestion.login'));
    }

    public function test_staff_activo_opera(): void
    {
        $staff = User::create(['name' => 'X', 'email' => 'x2@t.com', 'rol' => 'dev',
            'activo' => true, 'password' => Hash::make('x'), 'debe_cambiar_clave' => false]);

        $this->actingAs($staff, 'staff')
            ->get('/gestion/pedidos')
            ->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Transferencias;
use App\Models\Cliente;
use App\Models\CuentaBancaria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class TransferenciasTest extends TestCase
{
    use RefreshDatabase;

    private function cuenta(): CuentaBancaria
    {
        return CuentaBancaria::create([
            'banco' => 'Santander', 'titular' => 'Marcas Tecnología S.R.L', 'cuit' => '30-70867995-6',
            'tipo_cuenta' => 'Cta Cte', 'numero' => '10043/4', 'clave_tipo' => 'CBU',
            'clave' => '0720067020000001004340', 'alias' => 'tecnocelsantander', 'activo' => true,
        ]);
    }

    private function cliente(): Cliente
    {
        return Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'CLIENTE', 'cuit' => '20111',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    private function staff(string $rol): User
    {
        static $n = 0; $n++;
        return User::create([
            'name' => "S{$n}", 'email' => "s{$n}@tecnocel.com.ar", 'rol' => $rol,
            'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    public function test_cliente_ve_las_cuentas(): void
    {
        $this->cuenta();
        $this->actingAs($this->cliente())   // guard web
            ->get(route('datos-de-pago'))
            ->assertOk()
            ->assertSee('tecnocelsantander')
            ->assertSee('0720067020000001004340');
    }

    public function test_staff_ve_las_cuentas(): void
    {
        $this->cuenta();
        $this->actingAs($this->staff('vendedor'), 'staff')
            ->get(route('gestion.transferencias'))
            ->assertOk()
            ->assertSee('tecnocelsantander');
    }

    public function test_no_dev_no_puede_editar(): void
    {
        $c = $this->cuenta();
        Livewire::actingAs($this->staff('vendedor'), 'staff');

        Livewire::test(Transferencias::class)->call('editar', $c->id)->assertForbidden();
        Livewire::test(Transferencias::class)->call('eliminar', $c->id)->assertForbidden();
    }

    public function test_dev_crea_cuenta(): void
    {
        Livewire::actingAs($this->staff('dev'), 'staff');

        Livewire::test(Transferencias::class)
            ->call('nuevo')
            ->set('f.banco', 'Galicia')
            ->set('f.clave_tipo', 'CBU')
            ->set('f.clave', '0070999030004012345678')
            ->set('f.alias', 'tecnocelgalicia')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('cuentas_bancarias', ['banco' => 'Galicia', 'alias' => 'tecnocelgalicia']);
    }
}

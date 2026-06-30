<?php

namespace Tests\Feature;

use App\Livewire\GestionPedidos;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

// Permisos por cuenta para gestionar PEDIDOS y DEVOLUCIONES (ej. Federico, CEO).
class PermisosGestionTest extends TestCase
{
    use RefreshDatabase;

    private function ceo(array $extra = []): User
    {
        return User::create([
            'name' => 'Federico', 'email' => 'fede' . uniqid() . '@t.com', 'rol' => 'ceo',
            'password' => 'x', 'debe_cambiar_clave' => false,
        ] + $extra);
    }

    private function pedido(): Pedido
    {
        $cli = Cliente::create(['cod_client' => '00001', 'razon_social' => 'T', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);

        return Pedido::create(['numero' => Pedido::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'T', 'dolar' => 1000, 'total' => 1000, 'unidades' => 1, 'estado' => 'en_espera']);
    }

    public function test_metodos_de_permiso(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'dev@t.com', 'rol' => 'dev', 'password' => 'x', 'debe_cambiar_clave' => false]);
        $this->assertTrue($dev->puedeGestionarPedidos());
        $this->assertTrue($dev->puedeGestionarDevoluciones());

        $ceo = $this->ceo();
        $this->assertFalse($ceo->puedeGestionarPedidos());
        $this->assertFalse($ceo->puedeGestionarDevoluciones());

        $this->assertTrue($this->ceo(['puede_pedidos' => true])->puedeGestionarPedidos());
        $this->assertTrue($this->ceo(['puede_devoluciones' => true])->puedeGestionarDevoluciones());
    }

    public function test_ceo_con_permiso_avanza_el_pedido(): void
    {
        $this->actingAs($this->ceo(['puede_pedidos' => true]), 'staff');
        $p = $this->pedido();

        Livewire::test(GestionPedidos::class)->call('avanzar', $p->id);

        $this->assertSame('en_armado', $p->fresh()->estado);
    }

    public function test_ceo_sin_permiso_no_avanza_el_pedido(): void
    {
        $this->actingAs($this->ceo(), 'staff');
        $p = $this->pedido();

        Livewire::test(GestionPedidos::class)->call('avanzar', $p->id)->assertForbidden();

        $this->assertSame('en_espera', $p->fresh()->estado);   // quedó intacto
    }
}

<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PedidoNuevoAlertaTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod, string $vend): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => 'C', 'cuit' => '2030405060' . substr($cod, -1),
            'cod_vended' => $vend, 'password' => Hash::make('x'),
            'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    private int $seq = 0;

    private function pedido(Cliente $c, string $estado): Pedido
    {
        return Pedido::create([
            'numero' => 'P-' . (++$this->seq), 'cliente_id' => $c->id, 'cod_client' => $c->cod_client,
            'razon_social' => 'C', 'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => $estado,
        ]);
    }

    public function test_nuevos_solo_cuenta_los_en_espera_y_respeta_el_alcance(): void
    {
        $a = $this->cliente('01111', '09');
        $b = $this->cliente('02222', '10');
        $this->pedido($a, 'en_espera');   // nuevo (vend 09)
        $this->pedido($a, 'en_espera');   // nuevo (vend 09)
        $this->pedido($b, 'en_espera');   // nuevo (vend 10)
        $this->pedido($a, 'en_armado');   // ya tocado → NO cuenta

        $dev = User::create(['name' => 'D', 'email' => 'd@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $vend = User::create(['name' => 'V', 'email' => 'v@t.com', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('x')]);

        $this->assertSame(3, Pedido::nuevos()->count());               // 3 en_espera (no el en_armado)
        $this->assertSame(3, Pedido::nuevos()->delStaff($dev)->count());  // Dev ve todos
        $this->assertSame(2, Pedido::nuevos()->delStaff($vend)->count()); // vendedor 09: solo sus 2
    }

    public function test_badge_aparece_en_el_panel(): void
    {
        $dev = User::create(['name' => 'D', 'email' => 'd@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $this->actingAs($dev, 'staff');
        $this->pedido($this->cliente('01111', '09'), 'en_espera');

        $this->get(route('gestion.pedidos'))
            ->assertOk()
            ->assertSee('pedido(s) nuevo(s) sin procesar', false);   // el title del badge
    }
}

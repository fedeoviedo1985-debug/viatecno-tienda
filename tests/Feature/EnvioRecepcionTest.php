<?php

namespace Tests\Feature;

use App\Livewire\GestionPedidos;
use App\Livewire\MisPedidos;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class EnvioRecepcionTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create([
            'name' => "S{$n}", 'email' => "s{$n}@tecnocel.com.ar", 'rol' => $rol,
            'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    private function clienteConPedido(string $codVended, string $estado = 'enviado'): array
    {
        $cli = Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'CLIENTE', 'cuit' => '20111',
            'cod_vended' => $codVended, 'password' => Hash::make('x'),
            'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $pedido = Pedido::create([
            'numero' => 'P-00001', 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'CLIENTE', 'localidad' => 'MDP', 'dolar' => 1450,
            'total' => 50000, 'unidades' => 5, 'estado' => $estado,
        ]);
        return [$cli, $pedido];
    }

    public function test_dev_registra_guia_y_transporte(): void
    {
        [, $pedido] = $this->clienteConPedido('02');
        $this->actingAs($this->staff('dev'), 'staff');

        Livewire::test(GestionPedidos::class)
            ->call('abrirEnvio', $pedido->id)
            ->set('eGuia', '123456789')
            ->set('eTransporte', 'Andreani')
            ->call('guardarEnvio')
            ->assertHasNoErrors();

        $pedido->refresh();
        $this->assertSame('123456789', $pedido->guia);
        $this->assertSame('Andreani', $pedido->transporte);
    }

    public function test_no_dev_no_registra_guia(): void
    {
        [, $pedido] = $this->clienteConPedido('02');
        $this->actingAs($this->staff('vendedor', '02'), 'staff');

        Livewire::test(GestionPedidos::class)->call('abrirEnvio', $pedido->id)->assertForbidden();
    }

    public function test_cliente_confirma_recepcion(): void
    {
        [$cli, $pedido] = $this->clienteConPedido('02');
        Livewire::actingAs($cli);

        Livewire::test(MisPedidos::class)->call('confirmarRecepcion', $pedido->id);

        $pedido->refresh();
        $this->assertSame('recibido', $pedido->estado);
        $this->assertSame('cliente', $pedido->recibido_por);
        $this->assertNotNull($pedido->recibido_at);
    }

    public function test_vendedor_confirma_recepcion_de_su_cliente(): void
    {
        [, $pedido] = $this->clienteConPedido('02');
        $this->actingAs($this->staff('vendedor', '02'), 'staff');

        Livewire::test(GestionPedidos::class)->call('confirmarRecepcion', $pedido->id);

        $this->assertSame('recibido', $pedido->fresh()->estado);
        $this->assertSame('vendedor', $pedido->fresh()->recibido_por);
    }

    public function test_vendedor_no_confirma_recepcion_de_cliente_ajeno(): void
    {
        [, $pedido] = $this->clienteConPedido('10');   // cliente del vendedor 10
        $this->actingAs($this->staff('vendedor', '02'), 'staff');

        Livewire::test(GestionPedidos::class)->call('confirmarRecepcion', $pedido->id)->assertForbidden();
        $this->assertSame('enviado', $pedido->fresh()->estado);
    }
}

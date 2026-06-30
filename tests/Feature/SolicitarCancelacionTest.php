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

// Feature: el cliente SOLICITA cancelar un pedido ya en armado (no cancela: avisa al staff).
class SolicitarCancelacionTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod = '00001'): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => 'CLI '.$cod, 'cuit' => '20'.$cod.'1',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
    }

    private function pedido(Cliente $c, string $estado): Pedido
    {
        return Pedido::create(['numero' => 'P-'.$c->cod_client.'-'.$estado, 'cliente_id' => $c->id, 'cod_client' => $c->cod_client,
            'razon_social' => $c->razon_social, 'dolar' => 1000, 'total' => 1000, 'unidades' => 1, 'estado' => $estado]);
    }

    public function test_solo_se_solicita_en_estados_validos(): void
    {
        $c = $this->cliente();
        $this->assertFalse($this->pedido($c, 'en_espera')->puedeSolicitarCancelacion());   // en_espera = cancela directo
        $this->assertTrue($this->pedido($c, 'en_armado')->puedeSolicitarCancelacion());
        $this->assertTrue($this->pedido($c, 'en_chequeo')->puedeSolicitarCancelacion());
        $this->assertTrue($this->pedido($c, 'listo')->puedeSolicitarCancelacion());
        $this->assertFalse($this->pedido($c, 'enviado')->puedeSolicitarCancelacion());      // enviado = devolución
    }

    public function test_cliente_solicita_marca_sin_cancelar(): void
    {
        $c = $this->cliente();
        $p = $this->pedido($c, 'en_armado');

        Livewire::actingAs($c, 'web')->test(MisPedidos::class)
            ->call('abrirSolicitud', $p->id)
            ->set('motivoSolicitud', 'Me equivoqué de modelo')
            ->call('enviarSolicitud');

        $p->refresh();
        $this->assertTrue($p->cancelacionSolicitada());
        $this->assertSame('Me equivoqué de modelo', $p->cancelacion_solicitada_motivo);
        $this->assertFalse($p->cancelado());        // NO se canceló: lo decide el staff
        $this->assertSame('en_armado', $p->estado);  // sigue su curso
    }

    public function test_cliente_no_solicita_pedido_ajeno(): void
    {
        $mio = $this->cliente('00001');
        $otro = $this->cliente('00002');
        $ajeno = $this->pedido($otro, 'en_armado');

        Livewire::actingAs($mio, 'web')->test(MisPedidos::class)
            ->call('abrirSolicitud', $ajeno->id)
            ->call('enviarSolicitud');

        $this->assertFalse($ajeno->refresh()->cancelacionSolicitada());
    }

    public function test_staff_rechaza_la_solicitud(): void
    {
        $c = $this->cliente();
        $p = $this->pedido($c, 'en_armado');
        $p->solicitarCancelacion('test');
        $this->assertTrue($p->cancelacionSolicitada());

        $dev = User::create(['name' => 'Dev', 'email' => 'dev@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
        Livewire::actingAs($dev, 'staff')->test(GestionPedidos::class)->call('rechazarCancelacion', $p->id);

        $this->assertFalse($p->refresh()->cancelacionSolicitada());
    }

    public function test_no_se_re_solicita(): void
    {
        $c = $this->cliente();
        $p = $this->pedido($c, 'en_armado');
        $this->assertTrue($p->solicitarCancelacion('a'));
        $this->assertFalse($p->fresh()->puedeSolicitarCancelacion());   // ya pedida
        $this->assertFalse($p->fresh()->solicitarCancelacion('b'));     // no re-marca
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\MisPedidos;
use App\Models\Cliente;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Circuito de compra (CLIENTES.md) — Fase 2: notificar pago + retenciones.
class NotificarPagoTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod = '00001'): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => 'CLI '.$cod, 'cuit' => '20'.$cod.'1',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
    }

    private function pedido(Cliente $c): Pedido
    {
        return Pedido::create(['numero' => 'P-'.$c->cod_client, 'cliente_id' => $c->id, 'cod_client' => $c->cod_client,
            'razon_social' => $c->razon_social, 'dolar' => 1000, 'total' => 100000, 'unidades' => 1, 'estado' => 'en_armado']);
    }

    public function test_cliente_notifica_pago_con_comprobante(): void
    {
        Storage::fake('local');
        $c = $this->cliente();
        $p = $this->pedido($c);

        Livewire::actingAs($c, 'web')->test(MisPedidos::class)
            ->call('abrirPago', $p->id)
            ->set('pagoComprobante', UploadedFile::fake()->create('comprobante.pdf', 100, 'application/pdf'))
            ->call('enviarPago')
            ->assertHasNoErrors();

        $p->refresh();
        $this->assertTrue($p->pagoNotificado());
        $this->assertFalse($p->pagado());          // el staff todavía no confirmó
        $this->assertNotNull($p->pago_comprobante);
        Storage::disk('local')->assertExists($p->pago_comprobante);
    }

    public function test_notifica_con_retenciones_calcula_neto(): void
    {
        Storage::fake('local');
        $c = $this->cliente();
        $p = $this->pedido($c);   // total 100000

        Livewire::actingAs($c, 'web')->test(MisPedidos::class)
            ->call('abrirPago', $p->id)
            ->set('pagoComprobante', UploadedFile::fake()->image('comp.jpg'))
            ->call('agregarRetencion')
            ->set('retenciones.0.tipo', 'iva')
            ->set('retenciones.0.monto', 21000)
            ->set('retComprobantes', [UploadedFile::fake()->create('cert.pdf', 50, 'application/pdf')])
            ->call('enviarPago')
            ->assertHasNoErrors();

        $p->refresh();
        $this->assertSame(1, $p->retenciones()->count());
        $this->assertSame(21000, $p->totalRetenciones());
        $this->assertSame(79000, $p->netoConRetenciones());   // 100000 - 21000
        $this->assertNotEmpty($p->retencion_comprobantes);
    }

    public function test_no_notifica_pedido_ajeno(): void
    {
        Storage::fake('local');
        $mio = $this->cliente('00001');
        $otro = $this->cliente('00002');
        $ajeno = $this->pedido($otro);

        Livewire::actingAs($mio, 'web')->test(MisPedidos::class)
            ->call('abrirPago', $ajeno->id)
            ->set('pagoComprobante', UploadedFile::fake()->image('c.jpg'))
            ->call('enviarPago');

        $this->assertFalse($ajeno->refresh()->pagoNotificado());
    }

    public function test_comprobante_privado_solo_dueno_o_staff(): void
    {
        Storage::fake('local');
        $c = $this->cliente('00001');
        $p = $this->pedido($c);
        $p->update(['pago_notificado_at' => now(), 'pago_comprobante' => 'pagos/x.pdf']);
        Storage::disk('local')->put('pagos/x.pdf', 'dummy');

        $this->actingAs($c, 'web')->get(route('archivo.pago', $p))->assertOk();

        $otro = $this->cliente('00002');
        $this->actingAs($otro, 'web')->get(route('archivo.pago', $p))->assertForbidden();
    }
}

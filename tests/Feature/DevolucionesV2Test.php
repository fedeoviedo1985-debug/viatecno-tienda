<?php

namespace Tests\Feature;

use App\Livewire\AvisoRmas;
use App\Livewire\ClienteRmas;
use App\Livewire\GestionRmas;
use App\Models\Cliente;
use App\Models\Rma;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaLinea;
use App\Support\Devoluciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Devoluciones (RMA): cancelación por el cliente, referencia obligatoria al resolver,
// monto = lo pagado según factura, y badge vivo.
class DevolucionesV2Test extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function cliente(string $cod = '00001'): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => "C $cod", 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
    }

    private function rma(Cliente $cli, string $estado, array $linea = []): Rma
    {
        $r = Rma::create(['numero' => 'R-' . $cli->cod_client . $estado, 'cliente_id' => $cli->id, 'cod_client' => $cli->cod_client,
            'cod_vended' => $cli->cod_vended, 'empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => '0001',
            'fecha_factura' => now()->subDays(5), 'estado' => $estado]);
        $r->lineas()->create($linea + ['cod_articu' => 'A1', 'descripcion' => 'X', 'cantidad' => 1, 'cant_facturada' => 2,
            'motivo_cat' => 'falla', 'motivo_texto' => 'no anda', 'resolucion_pref' => 'nota_credito']);
        return $r;
    }

    public function test_cliente_cancela_su_solicitud(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli, 'web');
        $r = $this->rma($cli, 'solicitada');

        Livewire::test(ClienteRmas::class)->call('cancelarSolicitud', $r->id);

        $this->assertSame('cancelada', $r->fresh()->estado);
    }

    public function test_cliente_no_cancela_si_no_esta_solicitada(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli, 'web');
        $r = $this->rma($cli, 'autorizada');

        Livewire::test(ClienteRmas::class)->call('cancelarSolicitud', $r->id);

        $this->assertSame('autorizada', $r->fresh()->estado);
    }

    public function test_cliente_no_cancela_rma_ajeno(): void
    {
        $duenio = $this->cliente('00001');
        $r = $this->rma($duenio, 'solicitada');

        $this->actingAs($this->cliente('00002'), 'web');
        Livewire::test(ClienteRmas::class)->call('cancelarSolicitud', $r->id);

        $this->assertSame('solicitada', $r->fresh()->estado);
    }

    public function test_un_rma_cancelado_libera_el_cupo(): void
    {
        $cli = $this->cliente();
        $this->rma($cli, 'cancelada');   // 1 unidad reclamada pero cancelada

        // cant facturada 2; el cancelado no cuenta → reclamable sigue 2.
        $this->assertSame(2.0, Devoluciones::cantidadReclamable('marcas', 'FAC', '0001', 'A1', 2.0));
    }

    public function test_resolver_exige_referencia_y_la_guarda(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $cli = $this->cliente();
        $r = $this->rma($cli, 'recibida');

        // Sin referencia → error, no resuelve.
        Livewire::test(GestionRmas::class)
            ->call('gestionar', $r->id)
            ->call('resolver')
            ->assertHasErrors('eRef');
        $this->assertSame('recibida', $r->fresh()->estado);

        // Con referencia → resuelve y la guarda.
        Livewire::test(GestionRmas::class)
            ->call('gestionar', $r->id)
            ->set('eRef', 'NC A 0001-00001234')
            ->call('resolver');
        $r->refresh();
        $this->assertSame('resuelta', $r->estado);
        $this->assertSame('NC A 0001-00001234', $r->resolucion_ref);
    }

    public function test_monto_nc_sale_de_lo_pagado_en_la_factura(): void
    {
        $cli = $this->cliente();
        Venta::create(['empresa' => 'marcas', 'cod_client' => '00001', 'cod_vended' => null, 'fecha_emis' => now()->subDays(5),
            't_comp' => 'FAC', 'n_comp' => '0001', 'importe' => 1210, 'importe_iva' => 210, 'importe_neto' => 1000, 'signo' => 1]);
        VentaLinea::create(['empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => '0001', 'cod_articu' => 'A1',
            'descripcion' => 'X', 'cantidad' => 2, 'precio' => 500, 'importe' => 1000]);

        $r = $this->rma($cli, 'recibida');   // reclama 1 de 2 facturadas

        $montos = $r->montosNC();
        $this->assertSame(500.0, $montos['total']);   // 1000 × (1/2)
    }

    public function test_badge_cuenta_solicitudes_nuevas(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $cli = $this->cliente();
        $this->rma($cli, 'solicitada');
        $this->rma($cli, 'autorizada');   // no cuenta

        Livewire::test(AvisoRmas::class)->assertSet('cuenta', 1);
    }
}

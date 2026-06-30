<?php

namespace Tests\Feature;

use App\Livewire\MisComprobantes;
use App\Models\Cliente;
use App\Models\Venta;
use App\Models\VentaLinea;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MisComprobantesTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => "CLIENTE {$cod}", 'cuit' => '20'.$cod,
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    private function venta(string $cod, string $empresa, string $nComp): Venta
    {
        return Venta::create([
            'empresa' => $empresa, 'cod_client' => $cod, 'cod_vended' => '02',
            'fecha_emis' => Carbon::today()->toDateString(), 't_comp' => 'FAC', 'n_comp' => $nComp,
            'importe' => 50000, 'importe_iva' => 0, 'importe_neto' => 50000, 'signo' => 1,
        ]);
    }

    public function test_cliente_ve_solo_sus_comprobantes(): void
    {
        $this->venta('00001', 'tecnocel', 'MIO-1');
        $this->venta('00002', 'tecnocel', 'AJENO-1');

        Livewire::actingAs($this->cliente('00001'));
        Livewire::test(MisComprobantes::class)
            ->assertSee('MIO-1')
            ->assertDontSee('AJENO-1');
    }

    public function test_cliente_descarga_su_remito(): void
    {
        $this->cliente('00001');
        $v = $this->venta('00001', 'tecnocel', 'MIO-1');
        VentaLinea::create(['empresa' => 'tecnocel', 't_comp' => 'FAC', 'n_comp' => 'MIO-1',
            'cod_articu' => 'A1', 'descripcion' => 'CABLE', 'cantidad' => 1, 'precio' => 50000, 'importe' => 50000]);

        $this->actingAs(Cliente::where('cod_client', '00001')->first())
            ->get(route('comprobante.cliente', $v))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_cliente_no_descarga_comprobante_ajeno(): void
    {
        $this->cliente('00001');
        $ajeno = $this->venta('00002', 'tecnocel', 'AJENO-1');

        $this->actingAs(Cliente::where('cod_client', '00001')->first())
            ->get(route('comprobante.cliente', $ajeno))
            ->assertForbidden();
    }
}

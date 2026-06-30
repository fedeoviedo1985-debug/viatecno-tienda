<?php

namespace Tests\Feature;

use App\Livewire\VendedorPanel;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use App\Models\Venta;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class VendedorPanelTest extends TestCase
{
    use RefreshDatabase;

    private function vendedor(string $cod): User
    {
        static $n = 0;
        $n++;
        return User::create([
            'name' => "Vend {$n}", 'email' => "v{$n}@tecnocel.com.ar",
            'rol' => 'vendedor', 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    private function dev(): User
    {
        static $n = 0;
        $n++;
        return User::create([
            'name' => "Dev {$n}", 'email' => "d{$n}@tecnocel.com.ar",
            'rol' => 'dev', 'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    private function cliente(string $cod, string $codVended, string $razon): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => $razon, 'localidad' => 'MDP',
            'cuit' => '20'.$cod.'00', 'cod_vended' => $codVended,
            'password' => Hash::make('x'), 'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    private function venta(string $cod, string $codVended, $fecha, float $importe, string $tComp = 'FAC'): Venta
    {
        static $n = 0;
        $n++;
        $iva = round($importe - $importe / 1.21, 2);
        return Venta::create([
            'empresa' => 'marcas', 'cod_client' => $cod, 'cod_vended' => $codVended,
            'fecha_emis' => Carbon::parse($fecha)->toDateString(), 't_comp' => $tComp, 'n_comp' => 'C'.$n,
            'importe' => $importe, 'importe_iva' => $iva, 'importe_neto' => $importe - $iva,
            'signo' => $tComp === 'N/C' ? -1 : 1,
        ]);
    }

    public function test_ruta_accesible_al_vendedor(): void
    {
        $this->actingAs($this->vendedor('02'), 'staff')->get(route('gestion.mis-ventas'))->assertOk();
    }

    public function test_vendedor_ve_solo_su_cartera(): void
    {
        $this->cliente('00001', '02', 'CLIENTE DEL DOS');
        $this->cliente('00002', '10', 'CLIENTE DEL DIEZ');
        $this->venta('00001', '02', Carbon::today(), 10000);
        $this->venta('00002', '10', Carbon::today(), 20000);

        $this->actingAs($this->vendedor('02'), 'staff');
        Livewire::test(VendedorPanel::class)
            ->assertSee('00001')          // su cliente
            ->assertDontSee('00002');     // el del otro vendedor, NO
    }

    public function test_dev_ve_todas_las_carteras(): void
    {
        $this->cliente('00001', '02', 'CLIENTE DEL DOS');
        $this->cliente('00002', '10', 'CLIENTE DEL DIEZ');
        $this->venta('00001', '02', Carbon::today(), 10000);
        $this->venta('00002', '10', Carbon::today(), 20000);

        $this->actingAs($this->dev(), 'staff');
        Livewire::test(VendedorPanel::class)
            ->assertSee('00001')
            ->assertSee('00002');     // Dev ve las dos carteras
    }

    public function test_resumen_del_mes_suma_y_resta_nc(): void
    {
        $this->cliente('00001', '02', 'X');
        $this->venta('00001', '02', Carbon::today(), 100000, 'FAC');
        $this->venta('00001', '02', Carbon::today(), 30000, 'N/C');   // resta

        $r = AnalisisVentas::resumen('02', Carbon::today()->startOfMonth(), Carbon::today());
        $this->assertEqualsWithDelta(70000, $r['total'], 0.5);   // 100k - 30k
        $this->assertSame(1, $r['facturas']);                    // la N/C no cuenta como factura
    }

    public function test_evolucion_por_mes(): void
    {
        $this->cliente('00001', '02', 'X');
        $this->venta('00001', '02', Carbon::today(), 100000);
        $this->venta('00001', '02', Carbon::today()->subMonthsNoOverflow(2), 50000);

        $evo = AnalisisVentas::porMes('02', 12);

        $this->assertCount(12, $evo);
        $this->assertEqualsWithDelta(100000, $evo[Carbon::today()->format('Y-m')], 0.5);
        $this->assertEqualsWithDelta(50000, $evo[Carbon::today()->subMonthsNoOverflow(2)->format('Y-m')], 0.5);
    }

    public function test_semaforo_por_dias(): void
    {
        $this->assertSame('activo', AnalisisVentas::estado(5));
        $this->assertSame('tibio', AnalisisVentas::estado(45));
        $this->assertSame('dormido', AnalisisVentas::estado(120));
        $this->assertSame('dormido', AnalisisVentas::estado(null));
    }

    public function test_ficha_muestra_pedidos_web_e_historial(): void
    {
        $c = $this->cliente('00001', '02', 'CLIENTE UNO');
        $pedido = Pedido::create([
            'numero' => 'P-00099', 'cliente_id' => $c->id, 'cod_client' => '00001',
            'razon_social' => $c->razon_social, 'localidad' => 'MDP',
            'dolar' => 1450, 'total' => 88000, 'unidades' => 4, 'estado' => 'en_armado',
        ]);
        $this->venta('00001', '02', Carbon::today(), 50000, 'FAC');

        $this->actingAs($this->vendedor('02'), 'staff');
        Livewire::test(VendedorPanel::class)
            ->call('verCliente', '00001')
            ->assertSee('P-00099')           // su pedido web
            ->assertSee('FAC');              // su historial de compras
    }

    public function test_vendedor_no_abre_ficha_de_cliente_ajeno(): void
    {
        $this->cliente('00002', '10', 'CLIENTE AJENO');
        $this->venta('00002', '10', Carbon::today(), 10000);

        $this->actingAs($this->vendedor('02'), 'staff');
        Livewire::test(VendedorPanel::class)
            ->call('verCliente', '00002')
            ->assertForbidden();
    }

    public function test_cartera_marca_dormido_al_cliente_viejo(): void
    {
        $this->cliente('00001', '02', 'CLIENTE ACTIVO');
        $this->cliente('00002', '02', 'CLIENTE DORMIDO');
        $this->venta('00001', '02', Carbon::today()->subDays(3), 5000);
        $this->venta('00002', '02', Carbon::today()->subDays(200), 5000);

        $cartera = AnalisisVentas::cartera('02')->keyBy('cod_client');
        $this->assertSame('activo', $cartera['00001']->estado);
        $this->assertSame('dormido', $cartera['00002']->estado);
    }
}

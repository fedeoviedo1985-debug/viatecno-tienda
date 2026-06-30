<?php

namespace Tests\Feature;

use App\Livewire\GestionComisiones;
use App\Models\User;
use App\Models\Venta;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ComisionesTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null, float $sueldo = 0): User
    {
        static $n = 0; $n++;
        return User::create([
            'name' => "S{$n}", 'email' => "s{$n}@tecnocel.com.ar", 'rol' => $rol,
            'cod_vended' => $cod, 'sueldo_basico' => $sueldo, 'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    private function venta(string $empresa, string $cod, float $importe, float $iva, string $tComp = 'FAC'): void
    {
        $this->ventaEn($empresa, $cod, $importe, $iva, Carbon::today()->toDateString(), $tComp);
    }

    private function ventaEn(string $empresa, string $cod, float $importe, float $iva, string $fecha, string $tComp = 'FAC'): void
    {
        static $n = 0; $n++;
        Venta::create([
            'empresa' => $empresa, 'cod_client' => '00001', 'cod_vended' => $cod,
            'fecha_emis' => $fecha, 't_comp' => $tComp, 'n_comp' => "C{$n}",
            'importe' => $importe, 'importe_iva' => $iva, 'importe_neto' => $importe - $iva,
            'signo' => $tComp === 'N/C' ? -1 : 1,
        ]);
    }

    public function test_ruta_blindada_a_dev_y_ceo(): void
    {
        $this->get(route('gestion.comisiones'))->assertRedirect(route('gestion.login'));
        $this->actingAs($this->staff('vendedor', '02'), 'staff')->get(route('gestion.comisiones'))->assertForbidden();
        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.comisiones'))->assertOk();
        $this->actingAs($this->staff('dev'), 'staff')->get(route('gestion.comisiones'))->assertOk();
    }

    public function test_base_de_comision_marcas_neto_mas_tecnocel(): void
    {
        // Marcas: importe 121000, iva 21000 → neto 100000. Tecnocel: 50000 pleno.
        $this->venta('marcas', '02', 121000, 21000);
        $this->venta('tecnocel', '02', 50000, 0);

        $c = AnalisisVentas::baseComision('02', Carbon::today()->startOfMonth(), Carbon::today());

        $this->assertEqualsWithDelta(100000, $c['marcas'], 0.5);
        $this->assertEqualsWithDelta(50000, $c['tecnocel'], 0.5);
        $this->assertEqualsWithDelta(150000, $c['base'], 0.5);
        $this->assertEqualsWithDelta(10500, $c['comision'], 0.5);   // 150000 × 7%
    }

    public function test_nota_de_credito_resta(): void
    {
        $this->venta('marcas', '02', 121000, 21000);          // neto 100000
        $this->venta('marcas', '02', 12100, 2100, 'N/C');     // resta neto 10000

        $c = AnalisisVentas::baseComision('02', Carbon::today()->startOfMonth(), Carbon::today());
        $this->assertEqualsWithDelta(90000, $c['marcas'], 0.5);
    }

    public function test_total_suma_comision_mas_sueldo_y_se_edita(): void
    {
        $v = $this->staff('vendedor', '02', 200000);   // sueldo básico 200k
        $this->venta('tecnocel', '02', 100000, 0);     // base 100k → comisión 7000

        $this->actingAs($this->staff('dev'), 'staff');

        Livewire::test(GestionComisiones::class)
            ->assertSee('207.000');   // 7000 comisión + 200000 sueldo

        // Editar el sueldo lo persiste.
        Livewire::test(GestionComisiones::class)
            ->set("sueldos.{$v->id}", '300000')
            ->call('guardarSueldo', $v->id);

        $this->assertEquals(300000, (float) $v->fresh()->sueldo_basico);
    }

    public function test_comision_negativa_no_se_paga_y_se_arrastra(): void
    {
        // Mismo mes: venta chica + devolución grande → base negativa.
        $hoy = Carbon::today();
        $this->ventaEn('tecnocel', '02', 50000, 0, $hoy->toDateString());
        $this->ventaEn('tecnocel', '02', 200000, 0, $hoy->toDateString(), 'N/C');   // resta 200k
        [$y, $m] = array_map('intval', explode('-', $hoy->format('Y-m')));

        $r = AnalisisVentas::comisionMensual('02', $y, $m);

        $this->assertEqualsWithDelta(-10500, $r['bruta'], 0.5);            // (50000 − 200000) × 7%
        $this->assertEqualsWithDelta(0, $r['a_pagar'], 0.5);              // no se paga en negativo
        $this->assertEqualsWithDelta(-10500, $r['arrastre_nuevo'], 0.5);  // se arrastra al mes siguiente
    }

    public function test_el_arrastre_se_descuenta_del_mes_siguiente(): void
    {
        $hoy = Carbon::today();
        $ant = $hoy->copy()->subMonthNoOverflow();
        // Mes anterior NEGATIVO: FAC 20k − NC 120k = base −100k → bruta −7000.
        $this->ventaEn('tecnocel', '02', 20000, 0, $ant->toDateString());
        $this->ventaEn('tecnocel', '02', 120000, 0, $ant->toDateString(), 'N/C');
        // Mes actual POSITIVO: FAC 200k → bruta 14000.
        $this->ventaEn('tecnocel', '02', 200000, 0, $hoy->toDateString());
        [$y, $m] = array_map('intval', explode('-', $hoy->format('Y-m')));

        $r = AnalisisVentas::comisionMensual('02', $y, $m);

        $this->assertEqualsWithDelta(14000, $r['bruta'], 0.5);
        $this->assertEqualsWithDelta(-7000, $r['arrastre_previo'], 0.5);
        $this->assertEqualsWithDelta(7000, $r['a_pagar'], 0.5);           // 14000 − 7000
        $this->assertEqualsWithDelta(0, $r['arrastre_nuevo'], 0.5);
    }

    public function test_el_sueldo_se_paga_entero_aunque_la_comision_sea_negativa(): void
    {
        $v = $this->staff('vendedor', '02', 200000);
        $hoy = Carbon::today();
        $this->ventaEn('tecnocel', '02', 50000, 0, $hoy->toDateString());
        $this->ventaEn('tecnocel', '02', 200000, 0, $hoy->toDateString(), 'N/C');

        $this->actingAs($this->staff('dev'), 'staff');

        // a_pagar = 0 → total a liquidar = sueldo íntegro (200.000), la comisión negativa no lo toca.
        Livewire::test(GestionComisiones::class)->assertSee('200.000');
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\GestionGanancias;
use App\Models\User;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GananciasTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, float $pct = 0): User
    {
        static $n = 0; $n++;
        return User::create([
            'name' => "S{$n}", 'email' => "s{$n}@tecnocel.com.ar", 'rol' => $rol,
            'porcentaje_socio' => $pct, 'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    private function ventaEmpresa(float $importe): void
    {
        static $n = 0; $n++;
        Venta::create([
            'empresa' => 'tecnocel', 'cod_client' => '00001', 'cod_vended' => '02',
            'fecha_emis' => Carbon::today()->toDateString(), 't_comp' => 'FAC', 'n_comp' => "C{$n}",
            'importe' => $importe, 'importe_iva' => 0, 'importe_neto' => $importe, 'signo' => 1,
        ]);
    }

    public function test_ruta_solo_ceo(): void
    {
        $this->get(route('gestion.ganancias'))->assertRedirect(route('gestion.login'));
        $this->actingAs($this->staff('vendedor'), 'staff')->get(route('gestion.ganancias'))->assertForbidden();
        $this->actingAs($this->staff('dev'), 'staff')->get(route('gestion.ganancias'))->assertForbidden();
        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.ganancias'))->assertOk();
    }

    public function test_ceo_edita_su_porcentaje_y_ve_su_parte(): void
    {
        $this->ventaEmpresa(1000000);          // base empresa 1.000.000
        $ceo = $this->staff('ceo', 0);

        $this->actingAs($ceo, 'staff');
        Livewire::test(GestionGanancias::class)
            ->set('miPorcentaje', '30')
            ->call('guardar');

        $this->assertEquals(30, (float) $ceo->fresh()->porcentaje_socio);

        // Su parte = 30% de 1.000.000 = 300.000
        Livewire::test(GestionGanancias::class)->assertSee('300.000');
    }

    public function test_un_ceo_no_ve_el_porcentaje_ni_la_parte_del_otro(): void
    {
        $this->ventaEmpresa(1000000);
        $ceoA = $this->staff('ceo', 10);   // 10% → parte 100.000
        $ceoB = $this->staff('ceo', 55);   // 55% → parte 550.000

        $this->actingAs($ceoA, 'staff');
        Livewire::test(GestionGanancias::class)
            ->assertSee('100.000')      // su parte
            ->assertDontSee('550.000')  // NO la del otro
            ->assertDontSee('55');      // NO el % del otro
    }
}

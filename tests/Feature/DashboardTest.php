<?php

namespace Tests\Feature;

use App\Livewire\Auth\StaffLogin;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaLinea;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create([
            'name' => ($rol === 'vendedor' ? "Vend{$cod}" : "S{$n}"), 'email' => "s{$n}@tecnocel.com.ar",
            'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('clave123'),
        ]);
    }

    private function venta(string $codVended, float $importe, string $articulo = 'P1'): void
    {
        static $n = 0; $n++;
        Venta::create([
            'empresa' => 'marcas', 'cod_client' => '0000'.$codVended, 'cod_vended' => $codVended,
            'fecha_emis' => Carbon::today()->toDateString(), 't_comp' => 'FAC', 'n_comp' => "C{$n}",
            'importe' => $importe, 'importe_iva' => 0, 'importe_neto' => $importe, 'signo' => 1,
        ]);
        VentaLinea::create(['empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => "C{$n}",
            'cod_articu' => $articulo, 'descripcion' => "ART {$articulo}", 'cantidad' => 1, 'precio' => $importe, 'importe' => $importe]);
    }

    public function test_ruta_dashboard_solo_dev_y_ceo(): void
    {
        $this->actingAs($this->staff('vendedor', '02'), 'staff')->get(route('gestion.dashboard'))->assertForbidden();
        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.dashboard'))->assertOk();
        $this->actingAs($this->staff('dev'), 'staff')->get(route('gestion.dashboard'))->assertOk();
    }

    public function test_ranking_vendedores_ordena_por_monto(): void
    {
        $this->staff('vendedor', '02');
        $this->staff('vendedor', '10');
        $this->venta('02', 300000);
        $this->venta('10', 100000);

        $r = AnalisisVentas::rankingVendedores(Carbon::today()->startOfMonth(), Carbon::today());
        $this->assertSame('02', $r->first()->cod_vended);
        $this->assertEqualsWithDelta(300000, $r->first()->total, 0.5);
    }

    public function test_login_redirige_por_rol(): void
    {
        User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'activo' => true, 'password' => Hash::make('clave123')]);
        Livewire::test(StaffLogin::class)->set('email', 'dev@tecnocel.com.ar')->set('password', 'clave123')
            ->call('login')->assertRedirect(route('gestion.dashboard'));

        User::create(['name' => 'V', 'email' => 'v@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '02', 'activo' => true, 'password' => Hash::make('clave123')]);
        Livewire::test(StaffLogin::class)->set('email', 'v@tecnocel.com.ar')->set('password', 'clave123')
            ->call('login')->assertRedirect(route('gestion.mis-ventas'));
    }
}

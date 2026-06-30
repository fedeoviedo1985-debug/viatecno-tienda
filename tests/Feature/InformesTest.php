<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaLinea;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InformesTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "s{$n}@t.com", 'rol' => $rol,
            'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);
    }

    private function producto(string $cod, string $cat, float $costo = null): Producto
    {
        return Producto::create(['codigo' => $cod, 'descripcion' => "ART {$cod}", 'rubro' => 'CABLES',
            'categoria' => $cat, 'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '',
            'precio_usd' => 2, 'costo_usd' => $costo, 'stock' => 10, 'disponibilidad' => 'disponible', 'activo' => true]);
    }

    private function venta(string $articulo, float $importe): void
    {
        static $n = 0; $n++;
        Venta::create(['empresa' => 'marcas', 'cod_client' => '00001', 'cod_vended' => '02',
            'fecha_emis' => Carbon::today()->toDateString(), 't_comp' => 'FAC', 'n_comp' => "C{$n}",
            'importe' => $importe, 'importe_iva' => 0, 'importe_neto' => $importe, 'signo' => 1]);
        VentaLinea::create(['empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => "C{$n}",
            'cod_articu' => $articulo, 'descripcion' => "ART {$articulo}", 'cantidad' => 1, 'precio' => $importe, 'importe' => $importe]);
    }

    public function test_ruta_informes_solo_dev_y_ceo(): void
    {
        $this->actingAs($this->staff('vendedor', '02'), 'staff')->get(route('gestion.informes'))->assertForbidden();
        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.informes'))->assertOk();
        $this->actingAs($this->staff('dev'), 'staff')->get(route('gestion.informes'))->assertOk();
    }

    public function test_ventas_por_categoria(): void
    {
        $this->producto('P1', 'cables');
        $this->producto('P2', 'fundas');
        $this->venta('P1', 100000);
        $this->venta('P2', 30000);

        $cats = AnalisisVentas::ventasPorCategoria(null, Carbon::today()->startOfMonth(), Carbon::today())->keyBy('categoria');
        $this->assertEqualsWithDelta(100000, $cats['cables']->total, 0.5);
        $this->assertEqualsWithDelta(30000, $cats['fundas']->total, 0.5);
    }

    public function test_rentabilidad_usa_el_costo(): void
    {
        // Producto con costo USD 1; dólar 1000 → costo línea = 1×1000×1 = 1000. Venta 5000 → margen 4000.
        $this->producto('P1', 'cables', 1.0);
        $this->venta('P1', 5000);

        $r = AnalisisVentas::rentabilidad(null, Carbon::today()->startOfMonth(), Carbon::today(), 1000);
        $this->assertEqualsWithDelta(5000, $r['ingreso_con_costo'], 0.5);
        $this->assertEqualsWithDelta(1000, $r['costo'], 0.5);
        $this->assertEqualsWithDelta(4000, $r['margen'], 0.5);
    }

    public function test_export_excel(): void
    {
        $this->producto('P1', 'cables');
        $this->venta('P1', 100000);

        $this->actingAs($this->staff('dev'), 'staff')
            ->get(route('gestion.informe.excel', ['desde' => Carbon::today()->startOfMonth()->toDateString(), 'hasta' => Carbon::today()->toDateString()]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

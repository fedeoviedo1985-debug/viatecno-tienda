<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaLinea;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AnalisisAvanzadoTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "s{$n}@t.com", 'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);
    }

    private function producto(string $cod): Producto
    {
        return Producto::create(['codigo' => $cod, 'descripcion' => "ART {$cod}", 'rubro' => 'CABLES',
            'categoria' => 'cables', 'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '',
            'precio_usd' => 2, 'stock' => 10, 'disponibilidad' => 'disponible', 'activo' => true]);
    }

    private function venta(string $articulo, float $importe, $fecha, string $cod = '00001'): void
    {
        static $n = 0; $n++;
        Venta::create(['empresa' => 'marcas', 'cod_client' => $cod, 'cod_vended' => '02',
            'fecha_emis' => Carbon::parse($fecha)->toDateString(), 't_comp' => 'FAC', 'n_comp' => "C{$n}",
            'importe' => $importe, 'importe_iva' => 0, 'importe_neto' => $importe, 'signo' => 1]);
        VentaLinea::create(['empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => "C{$n}",
            'cod_articu' => $articulo, 'descripcion' => "ART {$articulo}", 'cantidad' => 1, 'precio' => $importe, 'importe' => $importe]);
    }

    public function test_ruta_analisis_solo_dev_y_ceo(): void
    {
        $this->actingAs($this->staff('vendedor', '02'), 'staff')->get(route('gestion.analisis'))->assertForbidden();
        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.analisis'))->assertOk();
    }

    public function test_curva_abc(): void
    {
        $this->producto('P1'); $this->producto('P2'); $this->producto('P3');
        $this->venta('P1', 800000, Carbon::today());   // 80%
        $this->venta('P2', 150000, Carbon::today());   // → 95%
        $this->venta('P3', 50000, Carbon::today());    // → 100%

        $abc = AnalisisVentas::curvaABC(null, Carbon::today()->subDay(), Carbon::today());
        $this->assertSame(1, $abc['clase']['A']);
        $this->assertSame(1, $abc['clase']['B']);
        $this->assertSame(1, $abc['clase']['C']);
    }

    public function test_drill_muestra_los_articulos_de_la_clase(): void
    {
        $this->producto('P1'); $this->producto('P2'); $this->producto('P3');
        $this->venta('P1', 800000, Carbon::today());
        $this->venta('P2', 150000, Carbon::today());
        $this->venta('P3', 50000, Carbon::today());

        \Livewire\Livewire::actingAs($this->staff('dev'), 'staff');
        \Livewire\Livewire::test(\App\Livewire\Analisis::class)
            ->set('desde', Carbon::today()->subDay()->toDateString())
            ->set('hasta', Carbon::today()->toDateString())
            ->call('verClase', 'A')
            ->assertSee('ART P1')      // P1 es clase A
            ->assertDontSee('ART P3'); // P3 es clase C, no en el drill de A
    }

    public function test_estacionalidad_por_mes(): void
    {
        $this->producto('P1');
        $this->venta('P1', 100000, Carbon::create(2025, 3, 15));  // marzo
        $this->venta('P1', 40000, Carbon::create(2024, 7, 10));   // julio

        $est = AnalisisVentas::estacionalidad();
        $this->assertEqualsWithDelta(100000, $est[3], 0.5);
        $this->assertEqualsWithDelta(40000, $est[7], 0.5);
    }

    public function test_clientes_dormidos_y_sin_rotacion(): void
    {
        Cliente::create(['cod_client' => '00001', 'razon_social' => 'DORMIDO', 'cuit' => '20', 'cod_vended' => '02',
            'password' => Hash::make('x'), 'autorizado_web' => true, 'habilitado' => true]);
        $this->producto('P1');
        $this->producto('P2');   // nunca vendido → sin rotación
        $this->venta('P1', 5000, Carbon::today()->subDays(200), '00001');   // compra vieja

        $dorm = AnalisisVentas::clientesDormidos(null, 90);
        $this->assertSame('00001', $dorm->first()->cod_client);

        $sinRot = AnalisisVentas::sinRotacion(90);
        $this->assertGreaterThanOrEqual(1, $sinRot['total']);   // P2 (y P1 si su venta es vieja)
    }
}

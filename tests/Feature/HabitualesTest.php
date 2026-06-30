<?php

namespace Tests\Feature;

use App\Livewire\MisHabituales;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaLinea;
use App\Support\Habituales;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class HabitualesTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $cod): Producto
    {
        return Producto::create([
            'codigo' => $cod, 'descripcion' => "ART {$cod}", 'rubro' => 'CABLES',
            'categoria' => 'cables', 'subcategoria' => '', 'grupo' => "G{$cod}", 'color' => null, 'marca' => '',
            'precio_usd' => 2, 'stock' => 10, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    private function compra(string $cod, string $articulo, string $nComp, float $precio, int $diasAtras = 0): void
    {
        Venta::create([
            'empresa' => 'marcas', 'cod_client' => $cod, 'cod_vended' => '02',
            'fecha_emis' => Carbon::today()->subDays($diasAtras)->toDateString(), 't_comp' => 'FAC', 'n_comp' => $nComp,
            'importe' => 1000, 'importe_iva' => 0, 'importe_neto' => 1000, 'signo' => 1,
        ]);
        VentaLinea::create([
            'empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => $nComp,
            'cod_articu' => $articulo, 'descripcion' => "ART {$articulo}", 'cantidad' => 1, 'precio' => $precio, 'importe' => $precio,
        ]);
    }

    public function test_ordena_por_veces_compradas(): void
    {
        $this->producto('P1');
        $this->producto('P2');
        // P1 en 3 facturas, P2 en 1.
        $this->compra('00001', 'P1', 'F1', 100, 20);
        $this->compra('00001', 'P1', 'F2', 110, 10);
        $this->compra('00001', 'P1', 'F3', 120, 0);    // última de P1 (hoy) = 120
        $this->compra('00001', 'P2', 'F4', 50, 5);

        $hab = Habituales::de('00001');

        $this->assertSame('P1', $hab->first()->codigo);
        $this->assertSame(3, $hab->first()->habitual_veces);
        $this->assertEquals(120, $hab->first()->habitual_precio);   // último precio pagado
    }

    public function test_no_incluye_compras_de_otro_cliente(): void
    {
        $this->producto('P1');
        $this->compra('00002', 'P1', 'F9', 100);   // de otro cliente

        $this->assertTrue(Habituales::de('00001')->isEmpty());
    }

    public function test_se_muestra_en_la_home_al_cliente(): void
    {
        $cli = Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'CLIENTE', 'cuit' => '20111',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $this->producto('P1');
        $this->compra('00001', 'P1', 'F1', 100);

        Livewire::actingAs($cli);
        Livewire::test(MisHabituales::class)
            ->assertSee('Comprá de nuevo')
            ->assertSee('Comprado 1');
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\CarruselesHome;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Carrito;
use App\Support\Categoria;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CarruselesHomeTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $desc, bool $destacado = false): Producto
    {
        $sep = Variante::separar($desc);
        $cat = Categoria::de('SILICON CASE');
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => 'SILICON CASE',
            'categoria' => $cat, 'subcategoria' => Categoria::subDe($cat, 'SILICON CASE'),
            'grupo' => 'SILICON CASE||' . mb_strtoupper($sep['base']), 'color' => $sep['color'],
            'precio_usd' => 2.0, 'stock' => 5, 'disponibilidad' => 'disponible',
            'activo' => true, 'destacado' => $destacado,
        ]);
    }

    public function test_destacados_aparecen(): void
    {
        $this->producto('A1', 'SILICON CASE A06 NEGRO', destacado: true);
        $this->producto('B1', 'SILICON CASE A16 NEGRO', destacado: false);

        $dest = Livewire::test(CarruselesHome::class)->viewData('destacados');
        $grupos = $dest->map(fn ($vars) => $vars->first()->grupo)->all();

        $this->assertContains('SILICON CASE||SILICON CASE A06', $grupos);
        $this->assertNotContains('SILICON CASE||SILICON CASE A16', $grupos);
    }

    public function test_los_grupos_con_foto_van_primero(): void
    {
        // Sin foto (se crea PRIMERO → sin el orden por foto, iría primero).
        $this->producto('SF1', 'SILICON CASE A06 NEGRO', destacado: true);
        // Con foto (se crea DESPUÉS).
        $this->producto('CF1', 'SILICON CASE A16 NEGRO', destacado: true)->update(['foto' => 'productos/cf1.webp']);

        $dest = Livewire::test(CarruselesHome::class)->viewData('destacados');

        // El que tiene foto va primero, aunque se haya creado después.
        $this->assertSame('SILICON CASE||SILICON CASE A16', $dest->first()->first()->grupo);
    }

    public function test_oferta_con_flag_pero_sin_precio_rebajado_no_aparece(): void
    {
        // Flag `oferta` sin precio rebajado real: se cobraría al precio normal → NO es oferta.
        $this->producto('O2', 'SILICON CASE A36 NEGRO')->update(['oferta' => true]);

        $c = Livewire::test(CarruselesHome::class);
        $grupos = $c->viewData('ofertas')->map(fn ($vars) => $vars->first()->grupo)->all();
        $this->assertNotContains('SILICON CASE||SILICON CASE A36', $grupos);
    }

    public function test_mas_vendidos_sale_de_pedidos(): void
    {
        $p = $this->producto('A1', 'SILICON CASE A06 NEGRO');
        $cli = Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'T', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $pedido = Pedido::create([
            'numero' => 'P-00001', 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'dolar' => 1000, 'total' => 4000, 'unidades' => 4, 'estado' => 'en_espera',
        ]);
        $pedido->lineas()->create([
            'codigo' => 'A1', 'descripcion' => 'SILICON CASE A06 NEGRO', 'rubro' => 'SILICON CASE',
            'cantidad' => 4, 'precio_usd' => 2.0, 'precio_pesos' => 2000, 'subtotal' => 8000,
        ]);

        $mv = Livewire::test(CarruselesHome::class)->viewData('masVendidos');
        $this->assertSame('SILICON CASE||SILICON CASE A06', $mv->first()->first()->grupo);
    }

    public function test_nuevos_ofertas_y_futuros_aparecen(): void
    {
        $this->producto('N1', 'SILICON CASE A06 NEGRO')->update(['nuevo' => true]);
        // Oferta REAL: precio rebajado efectivo (el flag solo ya no alcanza para el carrusel).
        $this->producto('O1', 'SILICON CASE A16 NEGRO')->update(['oferta' => true, 'precio_oferta_usd' => 1.0]);
        $this->producto('F1', 'SILICON CASE A26 NEGRO')->update(['disponibilidad' => 'en_camino']);

        $c = Livewire::test(CarruselesHome::class);
        $g = fn ($k) => $c->viewData($k)->map(fn ($vars) => $vars->first()->grupo)->all();

        $this->assertContains('SILICON CASE||SILICON CASE A06', $g('nuevos'));
        $this->assertContains('SILICON CASE||SILICON CASE A16', $g('ofertas'));
        $this->assertContains('SILICON CASE||SILICON CASE A26', $g('futuros'));
        // Un producto en camino NO debe colarse en destacados/nuevos (no es publicable).
        $this->assertNotContains('SILICON CASE||SILICON CASE A26', $g('nuevos'));
    }

    public function test_carrusel_inactivo_no_aparece(): void
    {
        $this->producto('D1', 'SILICON CASE A06 NEGRO', destacado: true);
        \App\Models\Ajuste::create(['clave' => 'carrusel_destacados_activo', 'valor' => '0', 'tipo' => 'bool', 'grupo' => 'carruseles', 'etiqueta' => 'Destacados']);
        \App\Support\Ajustes::olvidar();

        $this->assertTrue(Livewire::test(CarruselesHome::class)->viewData('destacados')->isEmpty());
    }

    public function test_oferta_por_precio_y_nuevo_por_fecha(): void
    {
        $this->producto('OF1', 'SILICON CASE A16 NEGRO')->update(['precio_oferta_usd' => 1.0]); // < 2.0 normal
        $this->producto('NU1', 'SILICON CASE A26 NEGRO')->update(['ingresado_at' => now()->toDateString()]);

        $c = Livewire::test(CarruselesHome::class);
        $g = fn ($k) => $c->viewData($k)->map(fn ($v) => $v->first()->grupo)->all();

        $this->assertContains('SILICON CASE||SILICON CASE A16', $g('ofertas'));
        $this->assertContains('SILICON CASE||SILICON CASE A26', $g('nuevos'));
    }

    public function test_agregar_desde_carrusel(): void
    {
        $cli = Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'T', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $this->actingAs($cli);
        $this->producto('A1', 'SILICON CASE A06 NEGRO', destacado: true);
        Carrito::vaciar();

        Livewire::test(CarruselesHome::class)->call('agregar', 'A1');
        $this->assertSame(1, Carrito::cantidadTotal());
    }
}

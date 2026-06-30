<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Support\Dolar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    private function producto(array $extra = []): Producto
    {
        return Producto::create(array_merge([
            'codigo'         => 'AN82',
            'descripcion'    => 'ANILLO CUADRADO TURQUESA',
            'rubro'          => 'ANILLOS',
            'precio_usd'     => 1.32,
            'stock'          => 44,
            'disponibilidad' => 'disponible',
            'activo'         => true,
        ], $extra));
    }

    public function test_precio_en_pesos_usa_el_dolar_bna(): void
    {
        Cache::put('dolar_bna', ['venta' => 1500, 'compra' => 1450, 'fuente' => 'BNA']);
        $p = $this->producto(['precio_usd' => 2.00]);

        $this->assertSame(1500, Dolar::venta());
        $this->assertSame(3000, $p->precioPesos());        // 2.00 x 1500
        $this->assertSame(2000, $p->precioPesos(1000));     // dolar explicito
    }

    public function test_dolar_fallback_sin_cache(): void
    {
        Cache::forget('dolar_bna');
        Cache::forget('dolar_bna_ultimo');
        $this->assertSame(Dolar::FALLBACK, Dolar::venta());
    }

    public function test_disponibilidad_desde_flag(): void
    {
        $this->assertSame('disponible', Producto::disponibilidadDesdeFlag('Stock'));
        $this->assertSame('disponible', Producto::disponibilidadDesdeFlag('R'));
        $this->assertSame('en_camino', Producto::disponibilidadDesdeFlag('V'));
        $this->assertSame('sin_stock', Producto::disponibilidadDesdeFlag('n'));
        $this->assertSame('sin_stock', Producto::disponibilidadDesdeFlag('N'));
        $this->assertSame('sin_stock', Producto::disponibilidadDesdeFlag(''));
    }

    public function test_scope_publicable_segun_disponibilidad_precio_y_activo(): void
    {
        $this->producto(['codigo' => 'OK1', 'disponibilidad' => 'disponible', 'precio_usd' => 1, 'activo' => true]);
        $this->producto(['codigo' => 'SINSTOCK', 'disponibilidad' => 'sin_stock']);
        $this->producto(['codigo' => 'ENCAMINO', 'disponibilidad' => 'en_camino']);
        $this->producto(['codigo' => 'SINPRECIO', 'precio_usd' => 0]);
        $this->producto(['codigo' => 'INACTIVO', 'activo' => false]);

        $publicables = Producto::publicable()->pluck('codigo')->all();

        $this->assertContains('OK1', $publicables);
        $this->assertNotContains('SINSTOCK', $publicables);
        $this->assertNotContains('ENCAMINO', $publicables);
        $this->assertNotContains('SINPRECIO', $publicables);
        $this->assertNotContains('INACTIVO', $publicables);
    }
}

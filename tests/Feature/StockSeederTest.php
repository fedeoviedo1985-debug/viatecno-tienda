<?php

namespace Tests\Feature;

use App\Models\Producto;
use Database\Seeders\StockSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Sync rápido de solo-stock (Fase 4): actualiza productos.stock por código, sin tocar nada más.
class StockSeederTest extends TestCase
{
    use RefreshDatabase;

    private function prod(string $cod, int $stock): Producto
    {
        return Producto::create([
            'codigo' => $cod, 'descripcion' => 'X ' . $cod, 'rubro' => 'R',
            'categoria' => 'otros', 'grupo' => 'G', 'color' => 'NEGRO',
            'precio_usd' => 2.0, 'stock' => $stock, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_actualiza_solo_el_stock_por_codigo(): void
    {
        $a = $this->prod('A1', 5);
        $b = $this->prod('B2', 10);

        $tocadas = (new StockSeeder)->sincronizar([
            ['codigo' => 'A1', 'stock' => 20],
            ['codigo' => 'B2', 'stock' => 0],
            ['codigo' => 'NOEXISTE', 'stock' => 99],   // se ignora
        ]);

        $this->assertSame(20, (int) $a->fresh()->stock);
        $this->assertSame(0, (int) $b->fresh()->stock);
        // No tocó precio ni disponibilidad.
        $this->assertSame('disponible', $a->fresh()->disponibilidad);
        $this->assertSame('2.0000', (string) $a->fresh()->precio_usd);
        $this->assertGreaterThanOrEqual(2, $tocadas);   // A1 y B2 (NOEXISTE no cuenta)
    }

    public function test_stock_negativo_de_tango_se_guarda(): void
    {
        $a = $this->prod('A1', 5);

        (new StockSeeder)->sincronizar([['codigo' => 'A1', 'stock' => -3]]);

        $this->assertSame(-3, (int) $a->fresh()->stock);
    }
}

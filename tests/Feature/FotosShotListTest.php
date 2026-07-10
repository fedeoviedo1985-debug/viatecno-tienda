<?php

namespace Tests\Feature;

use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// El comando fotos:shot-list arma la hoja de ruta priorizada de fotos a sacar.
class FotosShotListTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $rubro, string $desc, int $stock, int $precio): void
    {
        Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => $rubro,
            'categoria' => 'fundas', 'subcategoria' => '', 'grupo' => $rubro . '||' . $desc, 'color' => null,
            'precio_usd' => 0, 'precio_pesos' => $precio, 'stock' => $stock,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_genera_csv_priorizado_por_impacto(): void
    {
        // Rubro CARO (mucho stock×precio) y rubro barato: el caro debe ir primero.
        $this->producto('C1', 'SILICONE CASE', 'CASE A NEGRO', 100, 5000);
        $this->producto('C2', 'SILICONE CASE', 'CASE B ROJO', 100, 5000);
        $this->producto('B1', 'LLAVERO', 'LLAVERO X', 1, 100);

        $ruta = database_path('seeders/data/fotos-shot-list.csv');
        @unlink($ruta);

        $this->artisan('fotos:shot-list')->assertSuccessful();

        $this->assertFileExists($ruta);
        $csv = file_get_contents($ruta);
        $this->assertStringContainsString('SILICONE CASE', $csv);

        // El rubro caro (prioridad 1) aparece antes que el barato en el archivo.
        $posCase = strpos($csv, 'SILICONE CASE');
        $posLlavero = strpos($csv, 'LLAVERO');
        $this->assertLessThan($posLlavero, $posCase);
    }
}

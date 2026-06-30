<?php

namespace Tests\Feature;

use App\Models\FotoColor;
use App\Models\Producto;
use App\Support\FotoCategoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FotoCategoriaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FotoCategoria::olvidar();
        FotoColor::olvidar();
    }

    private function prod(array $attrs = []): Producto
    {
        return Producto::create(array_merge([
            'codigo' => 'X' . uniqid(), 'descripcion' => 'PROD', 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'grupo' => 'G', 'color' => 'NEGRO',
            'precio_usd' => 1.0, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ], $attrs));
    }

    public function test_devuelve_la_foto_propia_de_un_producto_de_la_categoria(): void
    {
        $this->prod(['foto' => 'productos/funda.webp']);
        $this->assertStringContainsString('productos/funda.webp', (string) FotoCategoria::deCategoria('fundas'));
    }

    public function test_prioriza_los_destacados(): void
    {
        $this->prod(['codigo' => 'A', 'foto' => 'productos/comun.webp', 'destacado' => false]);
        $this->prod(['codigo' => 'B', 'foto' => 'productos/destacada.webp', 'destacado' => true]);
        $this->assertStringContainsString('productos/destacada.webp', (string) FotoCategoria::deCategoria('fundas'));
    }

    public function test_sin_fotos_devuelve_null(): void
    {
        $this->prod(); // sin foto propia ni biblioteca
        $this->assertNull(FotoCategoria::deCategoria('fundas'));
    }

    public function test_resuelve_por_biblioteca_de_color_cuando_no_hay_foto_propia(): void
    {
        $this->prod(['grupo' => '', 'color' => 'NEGRO']); // sin foto propia
        FotoColor::fijar('SILICON CASE', '', 'Negro', 'fotos-color/sil-negro.webp');
        $this->assertStringContainsString('fotos-color/sil-negro.webp', (string) FotoCategoria::deRubro('SILICON CASE'));
    }

    public function test_ignora_productos_no_publicables(): void
    {
        $this->prod(['foto' => 'productos/oculta.webp', 'disponibilidad' => 'sin_stock']);
        $this->assertNull(FotoCategoria::deCategoria('fundas'));
    }

    public function test_el_home_muestra_la_foto_de_la_categoria(): void
    {
        $this->prod(['foto' => 'productos/portada-fundas.webp', 'destacado' => true]);
        $this->get('/')->assertOk()->assertSee('portada-fundas.webp', false);
    }
}

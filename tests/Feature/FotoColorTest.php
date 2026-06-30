<?php

namespace Tests\Feature;

use App\Models\FotoColor;
use App\Models\Producto;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FotoColorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FotoColor::olvidar();
    }

    private function prod(string $codigo, string $desc, string $rubro): Producto
    {
        $sep = Variante::separar($desc);

        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => $rubro,
            'categoria' => 'x', 'subcategoria' => '',
            'grupo' => mb_strtoupper($rubro) . '||' . mb_strtoupper($sep['base']),
            'color' => $sep['color'],
            'precio_usd' => 1, 'stock' => 1, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_prioridad_articulo_grupo_rubro(): void
    {
        $p = $this->prod('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');

        // Sin nada cargado → ícono (null).
        $this->assertNull($p->fotoUrl());

        // Nivel rubro: cubre el color en todos los modelos.
        FotoColor::fijar('SILICON CASE', '', 'Negro', 'fotos-color/rubro.webp');
        $this->assertStringContainsString('fotos-color/rubro.webp', $p->fotoUrl());

        // Nivel grupo: le gana al rubro para ese modelo puntual.
        FotoColor::fijar('SILICON CASE', $p->grupo, 'Negro', 'fotos-color/grupo.webp');
        $this->assertStringContainsString('fotos-color/grupo.webp', $p->fotoUrl());

        // Foto propia del artículo: le gana a todo.
        $p->update(['foto' => 'productos/propia.webp']);
        $this->assertStringContainsString('productos/propia.webp', $p->fotoUrl());
    }

    public function test_la_foto_de_rubro_se_reusa_en_todos_los_modelos(): void
    {
        $a06 = $this->prod('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');
        $iph = $this->prod('SC2', 'SILICON CASE IPH 15 NEGRO', 'SILICON CASE');

        FotoColor::fijar('SILICON CASE', '', 'Negro', 'fotos-color/negro.webp');

        // Una sola foto (rubro, Negro) cubre dos modelos distintos.
        $this->assertStringContainsString('fotos-color/negro.webp', $a06->fotoUrl());
        $this->assertStringContainsString('fotos-color/negro.webp', $iph->fotoUrl());
    }

    public function test_normaliza_color_truncado(): void
    {
        // "VER" (truncado en los datos) → colorLabel "Verde": comparte foto.
        $p = $this->prod('B1', 'BUMPER TABLET 7 A 9 VER', 'BUMPERS');
        $this->assertSame('Verde', $p->colorLabel());

        FotoColor::fijar('BUMPERS', '', 'Verde', 'fotos-color/verde.webp');
        $this->assertStringContainsString('fotos-color/verde.webp', $p->fotoUrl());
    }

    public function test_no_cruza_colores_ni_rubros(): void
    {
        $negro = $this->prod('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');
        $azul  = $this->prod('SC2', 'SILICON CASE A06 AZUL', 'SILICON CASE');

        FotoColor::fijar('SILICON CASE', '', 'Negro', 'fotos-color/negro.webp');

        $this->assertStringContainsString('fotos-color/negro.webp', $negro->fotoUrl());
        $this->assertNull($azul->fotoUrl());   // otro color, sin foto
    }
}

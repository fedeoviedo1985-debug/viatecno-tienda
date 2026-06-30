<?php

namespace Tests\Feature;

use App\Support\Recolor;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecolorTest extends TestCase
{
    public function test_colores_neutros_no_son_recoloreables(): void
    {
        $this->assertFalse(Recolor::esRecolorable('#1f2937'), 'negro');
        $this->assertFalse(Recolor::esRecolorable('#f9fafb'), 'blanco');
        $this->assertFalse(Recolor::esRecolorable('#9ca3af'), 'gris');
        $this->assertFalse(Recolor::esRecolorable('#e5e7eb'), 'transparente');
    }

    public function test_colores_vivos_si_son_recoloreables(): void
    {
        $this->assertTrue(Recolor::esRecolorable('#dc2626'), 'rojo');
        $this->assertTrue(Recolor::esRecolorable('#2563eb'), 'azul');
        $this->assertTrue(Recolor::esRecolorable('#2dd4bf'), 'verde agua');
    }

    public function test_recolorea_el_producto_y_respeta_el_fondo_blanco(): void
    {
        Storage::fake('public');

        // Base: mitad izquierda AZUL saturado, mitad derecha BLANCA (fondo).
        $img = imagecreatetruecolor(40, 20);
        imagefilledrectangle($img, 0, 0, 19, 19, imagecolorallocate($img, 30, 80, 210));
        imagefilledrectangle($img, 20, 0, 39, 19, imagecolorallocate($img, 255, 255, 255));
        ob_start();
        imagewebp($img);
        $bytes = ob_get_clean();
        imagedestroy($img);
        Storage::disk('public')->put('fotos-color/base.webp', $bytes);

        // Recolorear hacia ROJO.
        $salida = Recolor::generar('fotos-color/base.webp', '#dc2626');
        $this->assertNotNull($salida);

        $out = imagecreatefromstring($salida);
        // Producto (izquierda): ahora rojo → R domina sobre G y B.
        [$r, $g, $b] = $this->rgb($out, 8, 10);
        $this->assertGreaterThan($g + 40, $r, 'el producto quedó rojo');
        $this->assertGreaterThan($b + 40, $r);
        // Fondo (derecha): sigue blanco.
        [$r2, $g2, $b2] = $this->rgb($out, 32, 10);
        $this->assertGreaterThan(240, min($r2, $g2, $b2), 'el fondo blanco quedó intacto');
        imagedestroy($out);
    }

    private function rgb(\GdImage $img, int $x, int $y): array
    {
        $c = imagecolorat($img, $x, $y);

        return [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
    }
}

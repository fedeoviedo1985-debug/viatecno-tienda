<?php

namespace Tests\Feature;

use App\Support\FotoEdit;
use Tests\TestCase;

class FotoEditTest extends TestCase
{
    /** Imagen de prueba: fondo gris uniforme con un cuadrado de color en el centro. */
    private function imagenConFondo(int $w, int $h, array $fondo, array $centro): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefilledrectangle($img, 0, 0, $w - 1, $h - 1, imagecolorallocate($img, ...$fondo));
        $cx = (int) ($w / 2); $cy = (int) ($h / 2); $r = (int) (min($w, $h) / 6);
        imagefilledrectangle($img, $cx - $r, $cy - $r, $cx + $r, $cy + $r, imagecolorallocate($img, ...$centro));
        ob_start();
        imagewebp($img);
        $bytes = ob_get_clean();
        imagedestroy($img);

        return $bytes;
    }

    public function test_fondo_blanco_emparieja_el_fondo_a_blanco_puro(): void
    {
        $bytes = $this->imagenConFondo(200, 200, [205, 205, 205], [220, 40, 40]);
        $out = FotoEdit::procesar($bytes, ['fondo' => 'blanco']);
        $this->assertNotNull($out);

        $img = imagecreatefromstring($out);
        $c = imagecolorat($img, 3, 3);   // esquina = fondo
        $this->assertSame(255, ($c >> 16) & 255);
        $this->assertSame(255, ($c >> 8) & 255);
        $this->assertSame(255, $c & 255);
        // El centro (producto) NO se toca: sigue rojo.
        $cc = imagecolorat($img, 100, 100);
        $this->assertGreaterThan(150, ($cc >> 16) & 255);
        imagedestroy($img);
    }

    public function test_quitar_fondo_deja_las_esquinas_transparentes(): void
    {
        $bytes = $this->imagenConFondo(200, 200, [210, 210, 210], [40, 90, 220]);
        $out = FotoEdit::procesar($bytes, ['fondo' => 'transparente']);
        $this->assertNotNull($out);

        $img = imagecreatefromstring($out);
        $c = imagecolorat($img, 3, 3);
        $this->assertSame(127, ($c >> 24) & 0x7F, 'la esquina quedó transparente');
        imagedestroy($img);
    }

    public function test_encuadrar_devuelve_una_imagen_cuadrada(): void
    {
        // Rectangular (160x90) con el producto descentrado → debe salir cuadrada.
        $img = imagecreatetruecolor(160, 90);
        imagefilledrectangle($img, 0, 0, 159, 89, imagecolorallocate($img, 255, 255, 255));
        imagefilledrectangle($img, 20, 20, 60, 50, imagecolorallocate($img, 200, 30, 30));
        ob_start();
        imagewebp($img);
        $bytes = ob_get_clean();
        imagedestroy($img);

        $out = FotoEdit::procesar($bytes, ['encuadrar' => true]);
        $this->assertNotNull($out);
        $r = imagecreatefromstring($out);
        $this->assertSame(imagesx($r), imagesy($r), 'la imagen quedó cuadrada');
        imagedestroy($r);
    }

    public function test_realzar_devuelve_una_imagen_valida(): void
    {
        $bytes = $this->imagenConFondo(120, 120, [240, 240, 240], [120, 60, 30]);
        $out = FotoEdit::procesar($bytes, ['realzar' => true]);
        $this->assertNotNull($out);
        $r = @imagecreatefromstring($out);
        $this->assertNotFalse($r);
        imagedestroy($r);
    }
}

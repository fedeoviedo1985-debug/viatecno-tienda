<?php

namespace Tests\Feature;

use App\Support\Imagen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImagenTest extends TestCase
{
    public function test_foto_de_producto_se_guarda_a_1600px_para_el_zoom(): void
    {
        Storage::fake('public');

        // Subida grande (lo que da un celular): se reescala a 1600px de lado mayor,
        // manteniendo proporción → margen para ampliar estilo Mercado Libre sin pixelar.
        $ruta = Imagen::guardarProducto(UploadedFile::fake()->image('foto.jpg', 2400, 1800), 'COD-1');

        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($ruta));
        $this->assertSame(1600, max($w, $h));   // antes 900; ahora hay zoom real
        $this->assertSame(1200, min($w, $h));   // proporción 4:3 preservada (no deforma)
    }

    public function test_no_agranda_una_foto_mas_chica_que_el_tope(): void
    {
        Storage::fake('public');

        // Si la suben más chica que 1600, no se estira hacia arriba (no se pixela/deforma).
        $ruta = Imagen::guardarFotoColor(UploadedFile::fake()->image('c.jpg', 800, 800), 'SILICON CASE', '', 'Negro');

        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($ruta));
        $this->assertSame(800, $w);
        $this->assertSame(800, $h);
    }

    public function test_subir_una_foto_reemplaza_la_bajada_automaticamente(): void
    {
        Storage::fake('public');

        // La foto bajada de la web del fabricante y la que sube Federico van al MISMO
        // archivo: la nueva tiene que pisar a la vieja (antes quedaba la automática).
        $auto = Imagen::guardarProductoDesdeBytes(
            Storage::disk('public')->get(Imagen::guardarProducto(UploadedFile::fake()->image('a.jpg', 500, 500), 'TMP')),
            'COD-2'
        );
        $this->assertSame(500, getimagesizefromstring(Storage::disk('public')->get($auto))[0]);

        $propia = Imagen::guardarProducto(UploadedFile::fake()->image('b.jpg', 700, 700), 'COD-2');

        $this->assertSame($auto, $propia);
        $this->assertSame(700, getimagesizefromstring(Storage::disk('public')->get($propia))[0]);
    }

    public function test_la_url_de_la_foto_lleva_version_para_no_mostrar_la_vieja_en_cache(): void
    {
        Storage::fake('public');
        $ruta = Imagen::guardarProducto(UploadedFile::fake()->image('c.jpg', 500, 500), 'COD-3');

        $this->assertMatchesRegularExpression('#/storage/productos/cod-3\.webp\?v=\d+$#', \App\Models\Producto::urlVersionada($ruta));
    }
}

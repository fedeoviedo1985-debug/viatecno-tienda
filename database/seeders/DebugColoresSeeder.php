<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Support\Categoria;
use App\Support\Variante;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

// Datos para el smoke de rotación de foto por color (debug/colores.cjs): un mismo
// grupo con DOS colores, cada uno con su propia foto WebP real y distinta, para
// verificar en navegador que al hover/click en un color rota la imagen.
// Idempotente. NUNCA en producción.
class DebugColoresSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DebugColoresSeeder no corre en producción.');

            return;
        }

        $colores = [
            ['DBGCOL1', 'AURICULAR DEBUG COLOR NEGRO', [31, 41, 55]],   // gris oscuro
            ['DBGCOL2', 'AURICULAR DEBUG COLOR BLANCO', [249, 250, 251]], // casi blanco
        ];

        foreach ($colores as [$codigo, $desc, $rgb]) {
            $ruta = "productos/{$codigo}.webp";
            Storage::disk('public')->put($ruta, $this->webp($rgb));

            $sep = Variante::separar($desc);
            $cat = Categoria::de('AURICULARES');
            Producto::updateOrCreate(
                ['codigo' => $codigo],
                [
                    'descripcion' => $desc, 'rubro' => 'AURICULARES', 'categoria' => $cat,
                    'subcategoria' => Categoria::subDe($cat, 'AURICULARES'),
                    'grupo' => 'AURICULARES||' . mb_strtoupper($sep['base']),
                    'color' => $sep['color'], 'foto' => $ruta,
                    'precio_usd' => 1, 'stock' => 10,
                    'disponibilidad' => 'disponible', 'activo' => true,
                ],
            );
        }

        $this->command?->info('Debug colores: DBGCOL1 (negro) + DBGCOL2 (blanco) con foto, grupo AURICULAR DEBUG COLOR.');
    }

    /** Genera un WebP sólido de 200x200 del color dado (sin depender de archivos). */
    private function webp(array $rgb): string
    {
        $im = imagecreatetruecolor(200, 200);
        imagefill($im, 0, 0, imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]));
        ob_start();
        imagewebp($im);
        $bin = ob_get_clean();
        imagedestroy($im);

        return $bin;
    }
}

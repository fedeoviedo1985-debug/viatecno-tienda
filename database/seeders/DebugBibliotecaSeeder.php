<?php

namespace Database\Seeders;

use App\Models\FotoColor;
use App\Models\Producto;
use App\Support\Atributos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

// Datos para el smoke de la biblioteca de fotos por color en PEDIDO RÁPIDO
// (debug/biblioteca-fotos.cjs): un modelo de funda con 2 colores SIN foto propia,
// cuyas fotos salen de la biblioteca a nivel grupo (aislado, no toca fundas reales).
// Idempotente. NUNCA en producción.
class DebugBibliotecaSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DebugBibliotecaSeeder no corre en producción.');

            return;
        }

        $rubro = 'SILICON CASE';
        $colores = [
            ['DBGF1', 'SILICON CASE DEBUGFOTO A06 NEGRO',  'Negro',  [31, 41, 55]],
            ['DBGF2', 'SILICON CASE DEBUGFOTO A06 BLANCO', 'Blanco', [249, 250, 251]],
        ];

        $grupo = '';
        foreach ($colores as [$codigo, $desc, $colorLabel, $rgb]) {
            $p = Producto::updateOrCreate(
                ['codigo' => $codigo],
                Atributos::derivar($rubro, $desc) + [
                    'descripcion' => $desc, 'rubro' => $rubro, 'foto' => null,
                    'precio_usd' => 2, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
                ],
            );
            $grupo = $p->grupo;

            $ruta = 'fotos-color/dbgfoto-' . mb_strtolower($colorLabel) . '.webp';
            Storage::disk('public')->put($ruta, $this->webp($rgb));
            // Nivel GRUPO (aislado): solo este modelo, no las fundas reales.
            FotoColor::fijar($rubro, $grupo, $colorLabel, $ruta);
        }

        $this->command?->info("Debug biblioteca: modelo DEBUGFOTO A06 con fotos de biblioteca (negro/blanco), grupo {$grupo}.");
    }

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

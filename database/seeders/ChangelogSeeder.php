<?php

namespace Database\Seeders;

use App\Models\Changelog;
use Illuminate\Database\Seeder;

// Changelog/Novedades — ÚNICA fuente, de SOLO LECTURA en la web. Se edita solo desde
// acá, por código. VACÍO en Via Tecno: se quitó el historial de Tecnocel. Cargar los
// hitos reales de Via Tecno a medida que se construya, con FECHA + HORA reales del
// commit (git log) y una descripción que refleje la profundidad real del trabajo.
// Idempotente por título.
class ChangelogSeeder extends Seeder
{
    public function run(): void
    {
        $hitos = [
            // ['2026-06-30 12:00', 'nuevo', 'Título', 'Descripción del hito...'],
        ];

        foreach ($hitos as [$fecha, $tipo, $titulo, $desc]) {
            Changelog::updateOrCreate(
                ['titulo' => $titulo],
                ['fecha' => $fecha, 'tipo' => $tipo, 'descripcion' => $desc]
            );
        }
    }
}

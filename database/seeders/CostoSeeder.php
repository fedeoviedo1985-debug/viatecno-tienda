<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Actualiza el costo en USD de los productos desde Tango (lista 2). Job de lectura.
class CostoSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/costos.json');
        if (! is_file($ruta)) {
            $this->command->warn("No existe {$ruta}. Corré export-costos-tango.ps1 primero (omito costos).");
            return;
        }

        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta));
        $data = json_decode($crudo, true);
        if (! is_array($data)) {
            $this->command->error('costos.json inválido.');
            return;
        }

        $n = 0;
        foreach (array_chunk($data, 500) as $chunk) {
            DB::transaction(function () use ($chunk, &$n) {
                foreach ($chunk as $c) {
                    $cod = trim($c['codigo'] ?? '');
                    if ($cod === '') {
                        continue;
                    }
                    $n += DB::table('productos')->where('codigo', $cod)->update(['costo_usd' => $c['costo'] ?? null]);
                }
            });
        }

        $this->command->info("Costos actualizados en {$n} productos.");
    }
}

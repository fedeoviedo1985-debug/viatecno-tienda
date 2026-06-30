<?php

namespace Database\Seeders;

use App\Models\VentaLinea;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Carga los renglones de comprobantes exportados de Tango (GVA53) — job de
// LECTURA repetible. Lee NDJSON (un objeto por línea) en STREAMING por el volumen
// (~746k entre Marcas y Tecnocel). Reemplaza las empresas que maneja el job.
class VentaLineaSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/venta_lineas.ndjson');
        if (! is_file($ruta)) {
            $this->command->warn("No existe {$ruta}. Corré export-venta-lineas-tango.ps1 primero (omito renglones).");
            return;
        }

        // Reemplazo completo en UNA transacción: si el NDJSON viene truncado o el
        // proceso se cae a mitad de la re-inserción, se hace ROLLBACK y la tabla NO
        // queda vacía/parcial (lee en streaming, solo agrupa los INSERT por chunks).
        $total = DB::transaction(function () use ($ruta) {
            VentaLinea::whereIn('empresa', ['marcas', 'tecnocel'])->delete();

            $fh = fopen($ruta, 'r');
            $buffer = [];
            $total = 0;
            $ahora = now();

            while (($line = fgets($fh)) !== false) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $l = json_decode($line, true);
                if (! is_array($l) || trim($l['n_comp'] ?? '') === '') {
                    continue;
                }
                $buffer[] = [
                    'empresa'     => $l['empresa'] ?? 'marcas',
                    't_comp'      => $l['t_comp'] ?? 'FAC',
                    'n_comp'      => trim($l['n_comp']),
                    'cod_articu'  => $l['cod_articu'] ?? '',
                    'descripcion' => mb_substr((string) ($l['descripcion'] ?? ''), 0, 120),
                    'cantidad'    => $l['cantidad'] ?? 0,
                    'precio'      => $l['precio'] ?? 0,
                    'importe'     => $l['importe'] ?? 0,
                    'created_at'  => $ahora,
                    'updated_at'  => $ahora,
                ];

                if (count($buffer) >= 1000) {
                    DB::table('venta_lineas')->insert($buffer);
                    $total += count($buffer);
                    $buffer = [];
                }
            }
            fclose($fh);

            if ($buffer) {
                DB::table('venta_lineas')->insert($buffer);
                $total += count($buffer);
            }

            return $total;
        });

        $this->command->info("Renglones de comprobantes: {$total} cargados.");
    }
}

<?php

namespace Database\Seeders;

use App\Models\Venta;
use Illuminate\Database\Seeder;

// Carga las ventas exportadas de Tango (GVA12) — job de LECTURA repetible.
// Idempotente: upsert por (empresa, t_comp, n_comp). El re-sync refresca importes
// y mantiene el espejo al día sin duplicar.
class VentaSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/ventas.json');
        if (! is_file($ruta)) {
            $this->command->warn("No existe {$ruta}. Corré export-ventas-tango.ps1 primero (omito ventas).");
            return;
        }

        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta));
        $data = json_decode($crudo, true);
        if (! is_array($data)) {
            $this->command->error('ventas.json inválido.');
            return;
        }

        $total = 0;
        foreach (array_chunk($data, 500) as $chunk) {
            $filas = [];
            foreach ($chunk as $v) {
                $cod = trim($v['cod_client'] ?? '');
                $ncomp = trim($v['n_comp'] ?? '');
                if ($cod === '' || $ncomp === '') {
                    continue;
                }
                $filas[] = [
                    'empresa'      => $v['empresa'] ?? 'marcas',
                    'cod_client'   => $cod,
                    'cod_vended'   => ($v['cod_vended'] ?? '') ?: null,
                    'fecha_emis'   => $v['fecha_emis'],
                    't_comp'       => $v['t_comp'],
                    'n_comp'       => $ncomp,
                    'importe'      => $v['importe'] ?? 0,
                    'importe_iva'  => $v['importe_iva'] ?? 0,
                    'importe_neto' => $v['importe_neto'] ?? 0,
                    'signo'        => $v['signo'] ?? 1,
                    'cae'          => ($v['cae'] ?? '') ?: null,
                    'cae_vto'      => $v['cae_vto'] ?? null,
                    'pto_vta'      => ($v['pto_vta'] ?? '') ?: null,
                ];
            }
            if ($filas) {
                Venta::upsert(
                    $filas,
                    ['empresa', 't_comp', 'n_comp'],
                    ['cod_client', 'cod_vended', 'fecha_emis', 'importe', 'importe_iva', 'importe_neto', 'signo', 'cae', 'cae_vto', 'pto_vta']
                );
                $total += count($filas);
            }
        }

        $this->command->info("Ventas: {$total} comprobantes sincronizados.");
    }
}

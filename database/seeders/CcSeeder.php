<?php

namespace Database\Seeders;

use App\Models\CcMovimiento;
use Illuminate\Database\Seeder;

// Carga los movimientos de cuenta corriente exportados de Tango (GVA12).
// Job de lectura repetible: upsert por (empresa, t_comp, n_comp).
class CcSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/cc_movimientos.json');
        if (! is_file($ruta)) {
            $this->command->warn("No existe {$ruta}. Corré export-cc-tango.ps1 primero (omito CC).");
            return;
        }

        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta));
        $data = json_decode($crudo, true);
        if (! is_array($data)) {
            $this->command->error('cc_movimientos.json inválido.');
            return;
        }

        $total = 0;
        foreach (array_chunk($data, 500) as $chunk) {
            $filas = [];
            foreach ($chunk as $m) {
                $ncomp = trim($m['n_comp'] ?? '');
                $cod = trim($m['cod_client'] ?? '');
                // El contado (ESTADO='***') NO es cuenta corriente → nunca se carga.
                if ($ncomp === '' || $cod === '' || ($m['estado'] ?? '') === CcMovimiento::CONTADO) {
                    continue;
                }

                // Moneda de la cuenta por el prefijo (1xxxx = solo dólares).
                $moneda = CcMovimiento::monedaDe($cod);
                $importe = (float) ($m['importe'] ?? 0);
                $cotiz = (float) ($m['cotiz'] ?? 0);
                // Saldo en dólares = importe/cotiz (el importe en pesos es el cambio del día).
                $importeUsd = ($moneda === 'USD' && $cotiz > 0) ? round($importe / $cotiz, 2) : 0;

                $filas[] = [
                    'empresa'     => $m['empresa'] ?? 'marcas',
                    'moneda'      => $moneda,
                    'cod_client'  => $cod,
                    'cod_vended'  => ($m['cod_vended'] ?? '') ?: null,
                    'fecha_emis'  => $m['fecha_emis'],
                    't_comp'      => $m['t_comp'],
                    'n_comp'      => $ncomp,
                    'estado'      => ($m['estado'] ?? '') ?: null,
                    'leyenda'     => ($m['leyenda'] ?? '') ?: null,
                    'importe'     => $importe,
                    'cotiz'       => $cotiz ?: null,
                    'importe_usd' => $importeUsd,
                    'signo'       => $m['signo'] ?? 1,
                ];
            }
            if ($filas) {
                CcMovimiento::upsert($filas, ['empresa', 't_comp', 'n_comp'],
                    ['moneda', 'cod_client', 'cod_vended', 'fecha_emis', 'estado',
                        'leyenda', 'importe', 'cotiz', 'importe_usd', 'signo']);
                $total += count($filas);
            }
        }

        // Limpieza: borra cualquier contado que haya quedado de syncs anteriores
        // (antes se cargaba el '***' y eso inflaba el saldo con ventas de contado).
        $contado = CcMovimiento::where('estado', CcMovimiento::CONTADO)->delete();
        if ($contado > 0) {
            $this->command->warn("Eliminados {$contado} movimientos de CONTADO (no son cuenta corriente).");
        }

        $this->command->info("Movimientos de cuenta corriente: {$total} sincronizados.");
    }
}

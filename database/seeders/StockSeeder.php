<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Sync RÁPIDO de SOLO el stock numérico de Tango (Fase 4). Actualiza productos.stock por
// código en bloque; NO toca precio, disponibilidad, reservado ni nada más. Pensado para
// correr cada pocos minutos y achicar la ventana de desactualización con Tango (ventas por
// mostrador/otros canales). El flag de disponibilidad y el barrido fantasma siguen en el
// sync COMPLETO (ProductoSeeder), que corre en su cadencia más lenta.
class StockSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/stock.json');
        if (! is_file($ruta)) {
            $this->command?->error("No existe {$ruta}. Corre export-stock-tango.ps1 primero.");
            return;
        }
        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta));
        $rows = json_decode($crudo, true);
        if (! is_array($rows)) {
            $this->command?->error('stock.json inválido.');
            return;
        }

        $this->command?->info('Stock: ' . $this->sincronizar($rows) . ' artículos actualizados.');
    }

    /**
     * Actualiza productos.stock por código en bloque (UPDATE ... CASE, en chunks). Solo toca
     * los códigos que ya existen (WHERE codigo IN); ignora los desconocidos. Devuelve cuántas
     * filas tocó. Separado para poder testearlo con datos en memoria.
     */
    public function sincronizar(array $rows): int
    {
        $total = 0;
        foreach (array_chunk($rows, 500) as $chunk) {
            $cases = '';
            $bind = [];
            $in = [];
            foreach ($chunk as $r) {
                $cod = trim((string) ($r['codigo'] ?? ''));
                if ($cod === '') {
                    continue;
                }
                $cases .= 'WHEN ? THEN ? ';
                $bind[] = $cod;
                $bind[] = (int) round((float) ($r['stock'] ?? 0));
                $in[] = $cod;
            }
            if ($in === []) {
                continue;
            }
            $ph = implode(',', array_fill(0, count($in), '?'));
            $total += DB::update(
                "UPDATE productos SET stock = CASE codigo {$cases}END WHERE codigo IN ({$ph})",
                array_merge($bind, $in)
            );
        }

        return $total;
    }
}

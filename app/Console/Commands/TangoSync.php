<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

// Corre los seeders de LECTURA (Tango → web): lee los JSON/NDJSON que dejaron los
// export-*.ps1 y refresca clientes, productos/stock, ventas, renglones y costos.
// Lo invoca el orquestador sync-tango.ps1 después de correr los exports.
class TangoSync extends Command
{
    protected $signature = 'tango:sync {--liviano : Omite los pesados (renglones)}';

    protected $description = 'Sincroniza los datos leídos de Tango (clientes, productos, ventas, costos).';

    public function handle(): int
    {
        $seeders = [
            'Clientes'  => \Database\Seeders\ClienteSeeder::class,
            'Productos' => \Database\Seeders\ProductoSeeder::class,
            'Ventas'    => \Database\Seeders\VentaSeeder::class,
            'CuentaCte' => \Database\Seeders\CcSeeder::class,
            'Costos'    => \Database\Seeders\CostoSeeder::class,
        ];
        if (! $this->option('liviano')) {
            $seeders['Renglones'] = \Database\Seeders\VentaLineaSeeder::class;
        }

        foreach ($seeders as $nombre => $clase) {
            $this->info("→ {$nombre}…");
            $this->callSilent('db:seed', ['--class' => $clase, '--force' => true]);
            \App\Models\SyncEstado::registrar($nombre);
        }

        $this->info('Sync de Tango completo.');

        return self::SUCCESS;
    }
}

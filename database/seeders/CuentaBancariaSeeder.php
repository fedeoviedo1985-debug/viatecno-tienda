<?php

namespace Database\Seeders;

use App\Models\CuentaBancaria;
use Illuminate\Database\Seeder;

// Cuentas bancarias para transferencias. VACÍO en Via Tecno: cargar las cuentas
// reales de VIA MI FLOR NATAL SRL desde /gestion/transferencias (la web es el
// maestro) o completar este arreglo. Se quitaron las de Tecnocel (Marcas
// Tecnología SRL). Idempotente por alias.
class CuentaBancariaSeeder extends Seeder
{
    public function run(): void
    {
        $cuentas = [
            // ['banco' => '', 'titular' => 'VIA MI FLOR NATAL SRL', 'cuit' => '',
            //  'tipo_cuenta' => '', 'numero' => '', 'clave_tipo' => 'CBU', 'clave' => '',
            //  'alias' => '', 'nota' => '', 'orden' => 1],
        ];

        foreach ($cuentas as $c) {
            CuentaBancaria::firstOrCreate(['alias' => $c['alias']], $c);
        }
    }
}

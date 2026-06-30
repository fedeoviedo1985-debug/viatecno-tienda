<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Personal de Via Tecno. Arranca con UN solo admin (dev) para poder entrar al panel.
// Re-ejecutable (firstOrCreate por email): NO pisa la clave/datos si el usuario ya
// existe → la web es el maestro (se administra desde /gestion/personal).
//
// NOTA (conversión retail): Tecnocel tenía CEOs + vendedores con cod_vended (modelo
// mayorista). Via Tecno es MINORISTA: definir su esquema de roles/staff más adelante.
// Clave inicial documentada en Contexto.MD del escritorio (cambiar al primer ingreso).
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@viatecno.com.ar'],
            [
                'name' => 'Via Tecno Admin',
                'rol' => 'dev',
                'password' => Hash::make('viatecno'),
                'debe_cambiar_clave' => true,
            ]
        );
    }
}

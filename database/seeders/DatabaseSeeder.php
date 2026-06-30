<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Via Tecno arranca SIN datos de negocio (stock/clientes/ventas vacíos a la
        // espera de importar desde su propio Tango). Solo se siembra lo estructural.
        $this->call(StaffSeeder::class);          // 1 admin Via Tecno
        $this->call(AjusteSeeder::class);         // ajustes editables (estructura)
        $this->call(CuentaBancariaSeeder::class); // vacío hasta cargar las cuentas reales
        $this->call(ChangelogSeeder::class);      // vacío (historial propio de Via Tecno)

        // --- Reactivar cuando exista la integración con el Tango de Via Tecno ---
        // (leen los JSON exportados de Tango, hoy ausentes → stock vacío):
        // $this->call(ClienteSeeder::class);
        // $this->call(ProductoSeeder::class);
        // $this->call(VentaSeeder::class);
        // $this->call(VentaLineaSeeder::class);
        // $this->call(CcSeeder::class);
        // $this->call(CostoSeeder::class);
    }
}

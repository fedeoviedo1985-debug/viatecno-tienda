<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// `productos.reservado` se creó UNSIGNED, pero el `stock` de Tango puede ser NEGATIVO
// (artículos sobrevendidos). En MariaDB, `stock - reservado` con una columna unsigned hace
// underflow → "BIGINT UNSIGNED value is out of range". La pasamos a SIGNED para que la resta
// (scopePublicable / reservar) funcione con stock negativo. En sqlite (tests) no aplica.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE productos MODIFY reservado INT NOT NULL DEFAULT 0');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE productos MODIFY reservado INT UNSIGNED NOT NULL DEFAULT 0');
        }
    }
};

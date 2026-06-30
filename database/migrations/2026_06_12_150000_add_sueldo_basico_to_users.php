<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Sueldo básico del vendedor (Fase E3 — comisiones). Lo cargan los CEOs (solo
// ellos saben el monto). La liquidación del mes = comisión (7% de la base) +
// sueldo básico. Editable; abierto a modificaciones futuras.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('sueldo_basico', 12, 2)->default(0)->after('cod_vended');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sueldo_basico');
        });
    }
};

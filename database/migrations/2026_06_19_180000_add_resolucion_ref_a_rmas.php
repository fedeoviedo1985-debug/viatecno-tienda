<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Referencia REAL de la resolución de un RMA (decisión Lucas 2026-06-19): al resolver,
// el staff debe cargar el nº de la nota de crédito o del remito del reemplazo, para que
// "resuelta" no quede sin respaldo de que efectivamente se concretó.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rmas', function (Blueprint $table) {
            $table->string('resolucion_ref', 60)->nullable()->after('resolucion');
        });
    }

    public function down(): void
    {
        Schema::table('rmas', function (Blueprint $table) {
            $table->dropColumn('resolucion_ref');
        });
    }
};

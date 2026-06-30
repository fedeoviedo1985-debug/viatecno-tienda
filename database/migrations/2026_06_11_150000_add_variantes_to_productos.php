<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Agrupamiento de variantes: 'grupo' = clave de producto-base (rubro+descripción
// sin color) para mostrar UNA tarjeta con selector de color; 'color' = la variante.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('grupo', 220)->default('')->index()->after('categoria');
            $table->string('color', 60)->nullable()->after('grupo');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['grupo', 'color']);
        });
    }
};

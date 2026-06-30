<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Marca si una foto de la biblioteca fue GENERADA por recolor de software (no es una
// foto real tomada). Sirve para distinguirlas en el panel y poder revisarlas/reemplazarlas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fotos_color', function (Blueprint $table) {
            $table->boolean('generada')->default(false)->after('foto');
        });
    }

    public function down(): void
    {
        Schema::table('fotos_color', function (Blueprint $table) {
            $table->dropColumn('generada');
        });
    }
};

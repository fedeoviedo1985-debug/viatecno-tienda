<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Disponibilidad real, derivada del flag col A del GENERADOR (curado a mano):
//   disponible = 'Stock' o 'R' (hay stock) · sin_stock = 'n'/'N' · en_camino = 'V'.
// Es mas confiable que el stock numerico de Tango (que esta descuadrado).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('disponibilidad', 20)->default('sin_stock')->index()->after('stock');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('disponibilidad');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El vidrio templado generico (codigo 1) agrupa muchos modelos al mismo precio; el
// cliente elige su modelo en la web. Para que un mismo codigo pueda tener VARIAS
// lineas (un A54 + un iPhone 13), la identidad de la linea pasa a ser codigo+variante.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carrito_items', function (Blueprint $table) {
            $table->string('variante', 120)->default('')->after('codigo');
            $table->dropUnique(['cliente_id', 'codigo']);
            $table->unique(['cliente_id', 'codigo', 'variante']);
        });
    }

    public function down(): void
    {
        Schema::table('carrito_items', function (Blueprint $table) {
            $table->dropUnique(['cliente_id', 'codigo', 'variante']);
            $table->unique(['cliente_id', 'codigo']);
            $table->dropColumn('variante');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Guarda el MODELO elegido (ej. "iPhone 13") en la linea del pedido, para el vidrio
// generico codigo 1. El codigo sigue siendo 1; la variante viaja como nota para que
// el local sepa que vidrio mandar. Vacia para todos los demas productos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedido_lineas', function (Blueprint $table) {
            $table->string('variante', 120)->default('')->after('descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('pedido_lineas', function (Blueprint $table) {
            $table->dropColumn('variante');
        });
    }
};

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
        // Idempotente: en un intento previo la columna pudo quedar agregada antes de fallar.
        if (! Schema::hasColumn('carrito_items', 'variante')) {
            Schema::table('carrito_items', function (Blueprint $table) {
                $table->string('variante', 120)->default('')->after('codigo');
            });
        }

        Schema::table('carrito_items', function (Blueprint $table) {
            // Crear el unico NUEVO antes de tirar el viejo: el nuevo empieza por cliente_id,
            // asi satisface la foreign key y MariaDB permite dropear el viejo (errno 1553:
            // "Cannot drop index needed in a foreign key constraint").
            $table->unique(['cliente_id', 'codigo', 'variante']);
            $table->dropUnique(['cliente_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::table('carrito_items', function (Blueprint $table) {
            $table->unique(['cliente_id', 'codigo']);
            $table->dropUnique(['cliente_id', 'codigo', 'variante']);
            $table->dropColumn('variante');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// % de descuento del cupón, congelado al confirmar el pedido. Se escribe como
// PORC_DESC en el encabezado GVA21 al subir a Tango (Fase F). Guardamos el %
// además del monto en pesos (`descuento`) para no tener que re-derivarlo (el
// cupón pudo cambiar/borrarse después).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->decimal('descuento_porcentaje', 5, 2)->default(0)->after('descuento');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn('descuento_porcentaje');
        });
    }
};

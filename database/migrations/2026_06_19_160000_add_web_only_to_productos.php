<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Productos WEB-ONLY: existen solo en la web, NO en Tango (ej. el "Celeste" de los
// bumpers, que factura con el código del azul). El stock/disponibilidad lo maneja el
// staff a mano. Quedan EXENTOS del sync de stock de Tango y del barrido "fantasma"
// (si no, al no venir en el export de Tango se apagarían solos). Decisión Lucas
// 2026-06-19: "Tango manda siempre sobre el stock", salvo estos propios de la web.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('web_only')->default(false)->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('web_only');
        });
    }
};

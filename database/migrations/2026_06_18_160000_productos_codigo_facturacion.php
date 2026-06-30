<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Código de FACTURACIÓN: cuando un artículo de la web debe facturarse con OTRO código
// de Tango (no el suyo). Caso real: un mismo código de Tango llega en dos colores
// (ej. bumpers azul/celeste, "potpurri de los chinos"); en la web se muestran como dos
// colores distintos, pero ambos facturan con el código del azul. Vacío = factura con
// su propio `codigo` (lo normal).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('codigo_facturacion')->nullable()->after('codigo');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('codigo_facturacion');
        });
    }
};

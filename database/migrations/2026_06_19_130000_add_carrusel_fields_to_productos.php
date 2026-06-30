<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Datos para los carruseles configurables: fecha de ingreso real (de la partida más
// reciente de Tango) para "Nuevos ingresos" automático, y precio de oferta para el
// carrusel "Ofertas" (precio anterior tachado + rebajado). La web es maestra del
// precio de oferta; el sync de Tango no lo pisa.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->date('ingresado_at')->nullable()->after('oferta');      // MAX fecha de partida (Tango)
            $table->decimal('precio_oferta_usd', 10, 4)->nullable()->after('precio_usd');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['ingresado_at', 'precio_oferta_usd']);
        });
    }
};

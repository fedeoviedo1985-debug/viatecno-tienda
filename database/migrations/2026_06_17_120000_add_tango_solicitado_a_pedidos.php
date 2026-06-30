<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mitad B del puente (escritura): el staff "solicita" subir un pedido a Tango y el
// AGENTE LAN lo levanta de /api/agente/pedidos-pendientes. Esta marca distingue
// "listo para que el agente lo suba" de "todavía no". El candado real sigue siendo
// subido_tango_at (lo pone el callback cuando todas las bases del split ya tienen nº).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('tango_solicitado_at')->nullable()->after('subido_tango_at');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn('tango_solicitado_at');
        });
    }
};

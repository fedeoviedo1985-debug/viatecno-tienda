<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Solicitud de cancelación del CLIENTE para un pedido ya en armado (no cancela solo:
// avisa al staff, que decide). Estado lógico aparte del flujo, como cancelado_at.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('cancelacion_solicitada_at')->nullable()->after('cancelado_por');
            $table->string('cancelacion_solicitada_motivo', 255)->nullable()->after('cancelacion_solicitada_at');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['cancelacion_solicitada_at', 'cancelacion_solicitada_motivo']);
        });
    }
};

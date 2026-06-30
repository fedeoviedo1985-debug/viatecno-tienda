<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cancelación y eliminación de pedidos (decisión Lucas 2026-06-19):
//  - Cancelar = deja rastro: estado lógico "cancelado" con motivo + quién/cuándo.
//    NO se borra (sirve para análisis de por qué se caen los pedidos). El pedido
//    conserva su `estado` real (dónde del flujo se canceló).
//  - Eliminar = soft-delete (deleted_at), SOLO para basura (prueba/duplicado/spam),
//    restringido a Dev. Recuperable, no rompe FKs ni el historial.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('cancelado_at')->nullable()->after('recibido_por');
            $table->string('cancelado_motivo', 255)->nullable()->after('cancelado_at');
            $table->string('cancelado_por', 20)->nullable()->after('cancelado_motivo');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['cancelado_at', 'cancelado_motivo', 'cancelado_por', 'deleted_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Circuito de compra (CLIENTES.md) — Fase 1: el cliente elige método de pago y deja
// una nota al confirmar; Cuenta Corriente es un método extra que el staff habilita por
// cliente con un tope de días (30/60/90), apagado por defecto.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('metodo_pago', 30)->nullable()->after('estado');
            $table->text('nota')->nullable()->after('metodo_pago');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->boolean('cc_habilitada')->default(false)->after('habilitado');
            $table->unsignedSmallInteger('cc_dias_max')->nullable()->after('cc_habilitada');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['metodo_pago', 'nota']);
        });
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['cc_habilitada', 'cc_dias_max']);
        });
    }
};

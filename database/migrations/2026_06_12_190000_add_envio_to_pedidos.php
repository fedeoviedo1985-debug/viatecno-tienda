<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Datos de envío del pedido (estado "enviado") y confirmación de recepción.
// guia + transporte se cargan por texto; guia_foto es opcional (foto de la guía).
// El cliente (o el vendedor) confirma la recepción → pasa a "recibido".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('guia', 80)->nullable()->after('estado');         // Nº de guía
            $table->string('transporte', 120)->nullable()->after('guia');    // por dónde salió
            $table->string('guia_foto')->nullable()->after('transporte');    // foto de la guía (WebP)
            $table->timestamp('enviado_at')->nullable()->after('guia_foto');
            $table->timestamp('recibido_at')->nullable()->after('enviado_at');
            $table->string('recibido_por', 20)->nullable()->after('recibido_at'); // cliente | vendedor | dev
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['guia', 'transporte', 'guia_foto', 'enviado_at', 'recibido_at', 'recibido_por']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Localidad del cliente (de Tango GVA14) para completarla en el Excel del pedido
// (igual que el GENERADOR: "de dónde es" el cliente). Se guarda en el cliente y se
// congela en el pedido al confirmar (snapshot, como cod_client/razon_social).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('localidad')->nullable()->after('razon_social');
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('localidad')->nullable()->after('razon_social');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', fn (Blueprint $table) => $table->dropColumn('localidad'));
        Schema::table('pedidos', fn (Blueprint $table) => $table->dropColumn('localidad'));
    }
};

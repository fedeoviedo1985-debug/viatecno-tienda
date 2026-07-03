<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Marca los clientes RETAIL (consumidor final registrado desde la web, código
// serie W#####) para distinguirlos del padrón mayorista espejado de Tango.
// El sync de Tango (ClienteSeeder) upserta por cod_client, así que nunca los toca.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->boolean('es_retail')->default(false)->after('habilitado');
            $table->index('email');   // login retail por email
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropColumn('es_retail');
        });
    }
};

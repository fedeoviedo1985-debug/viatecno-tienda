<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Costo en USD del artículo (lista 2 "PRECIO COSTO USD" de Tango/GVA17), para los
// informes de rentabilidad. Se sincroniza con el job de lectura.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('costo_usd', 10, 4)->nullable()->after('precio_usd');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('costo_usd');
        });
    }
};

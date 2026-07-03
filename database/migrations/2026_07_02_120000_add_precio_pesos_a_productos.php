<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Precio minorista NATIVO EN PESOS (IVA incluido), como viene de la lista 1 del
// Tango de Via Tecno. Cuando está cargado, manda sobre el camino USD×dólar
// (herencia mayorista, que queda como fallback). También la oferta en pesos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('precio_pesos', 12, 2)->nullable()->after('precio_usd');
            $table->decimal('precio_oferta_pesos', 12, 2)->nullable()->after('precio_oferta_usd');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['precio_pesos', 'precio_oferta_pesos']);
        });
    }
};

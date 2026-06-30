<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Flags editables para los carruseles de la home: "nuevo" (Nuevos ingresos) y
// "oferta" (Ofertas). El staff los marca desde el panel de Productos, igual que
// "destacado". El sync de Tango no los pisa (la web es maestra de estos flags).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('nuevo')->default(false)->after('destacado');
            $table->boolean('oferta')->default(false)->after('nuevo');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['nuevo', 'oferta']);
        });
    }
};

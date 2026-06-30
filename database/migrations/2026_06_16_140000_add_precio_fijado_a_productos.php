<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Web maestro" para el precio: si el precio se editó/ajustó en la web, el sync
// (re-seed desde el Excel) NO lo pisa. Mismo patrón que `disp_fijada` para la
// disponibilidad. El Excel solo da el precio inicial de artículos nuevos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('precio_fijado')->default(false)->after('precio_usd');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('precio_fijado');
        });
    }
};

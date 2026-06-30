<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Marca que la disponibilidad fue FIJADA a mano desde el panel admin. Cuando está
// en true, el re-seed del catálogo (snapshot del Excel) NO pisa la disponibilidad
// (igual que ya respeta 'activo'). Así el override del admin es durable.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('disp_fijada')->default(false)->after('disponibilidad');
        });
    }

    public function down(): void
    {
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('disp_fijada'));
    }
};

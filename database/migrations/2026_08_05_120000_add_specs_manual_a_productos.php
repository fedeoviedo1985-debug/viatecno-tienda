<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ficha tecnica editada A MANO en el panel: el SpecsSeeder (investigacion
// automatica) no la pisa. Mismo modelo deliberado que precio_fijado/disp_fijada.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('productos', 'specs_manual')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->boolean('specs_manual')->default(false)->after('spec_fuente');
            });
        }
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('specs_manual');
        });
    }
};

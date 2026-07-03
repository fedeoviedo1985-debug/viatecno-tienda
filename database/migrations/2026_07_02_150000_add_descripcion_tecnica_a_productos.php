<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Ficha técnica del producto (texto plano, un renglón por espec). Se comparte
// entre las variantes de color del grupo. La carga es curada (investigación
// manual/asistida), la web es maestra: el sync de Tango NO la toca.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->text('descripcion_tecnica')->nullable()->after('nombre_comercial');
            $table->string('spec_fuente', 500)->nullable()->after('descripcion_tecnica');   // URL de donde salió la ficha
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['descripcion_tecnica', 'spec_fuente']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Campos editables desde el panel admin (Fase D):
// - nombre_comercial: override manual del nombre (la heurística NombreComercial
//   queda como default; si lo cargan, manda).
// - foto: ruta de la imagen del artículo (WebP optimizado), null = placeholder.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('nombre_comercial')->nullable()->after('descripcion');
            $table->string('foto')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['nombre_comercial', 'foto']);
        });
    }
};

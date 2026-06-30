<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Subcategoria (2º nivel). Hoy solo 'fundas' la usa (concentra ~68% del catálogo);
// para el resto queda ''. Se computa en el seeder con Categoria::subDe().
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('subcategoria', 40)->default('')->index()->after('categoria');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('subcategoria');
        });
    }
};

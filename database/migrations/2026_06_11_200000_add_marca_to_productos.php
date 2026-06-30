<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Marca de teléfono estructurada (atributo persistido, no se vuelve a parsear en
// runtime). Se computa en el seed con App\Support\Atributos; el admin la corrige.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('marca', 20)->default('')->index()->after('subcategoria');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('marca');
        });
    }
};

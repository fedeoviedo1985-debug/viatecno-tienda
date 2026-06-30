<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fotos EXTRA por modelo (compartidas por todos los colores de un `grupo`). La
// portada de cada artículo sigue siendo su foto propia o la de color (FotoColor);
// estas son las fotos adicionales de la galería (ángulos, packaging, detalle).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupo_fotos', function (Blueprint $table) {
            $table->id();
            $table->string('grupo')->index();
            $table->string('ruta');                       // ruta relativa en storage/public
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grupo_fotos');
    }
};

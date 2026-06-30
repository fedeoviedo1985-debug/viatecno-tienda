<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Motor de contenido editable: una fila por ajuste (clave-valor tipado, agrupado).
// Cubre datos de empresa, textos/banners, y toggles de módulos/secciones, todo
// editable desde el panel sin tocar código.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();
            $table->text('valor')->nullable();
            $table->string('tipo')->default('text');   // text | textarea | bool | url
            $table->string('grupo')->default('general'); // empresa | barra | modulos | ...
            $table->string('etiqueta');                  // label para el admin
            $table->string('ayuda')->nullable();         // pista opcional para el admin
            $table->integer('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes');
    }
};

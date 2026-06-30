<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Banners del hero de la home, editables desde el panel (imagen + texto + link).
// El hero muestra los activos (ordenados); si no hay ninguno, usa los slides por defecto.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('titulo')->nullable();
            $table->string('subtitulo')->nullable();
            $table->string('imagen')->nullable();   // ruta en disco 'public'
            $table->string('link')->nullable();      // a dónde lleva al hacer click
            $table->integer('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};

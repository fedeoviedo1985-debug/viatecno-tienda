<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Biblioteca de fotos por color (2 niveles, reutilizable):
//  - nivel TIPO  : (rubro, grupo='', color) → una foto cubre TODOS los modelos/
//                  tamaños de ese rubro en ese color (fundas, bumpers, agendas…).
//  - nivel MODELO: (rubro, grupo, color)    → foto específica de un modelo puntual
//                  (ej. cables, que son físicamente distintos dentro del rubro).
// Resolución (en Producto::fotoUrl): foto del artículo > (rubro,grupo,color) >
// (rubro,'',color) > ícono. 'grupo' usa '' (no NULL) para que el unique funcione.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fotos_color', function (Blueprint $table) {
            $table->id();
            $table->string('rubro');             // tipo (rubro de Tango), normalizado MAYÚS
            $table->string('grupo')->default(''); // '' = aplica a todo el rubro; si no, ese modelo
            $table->string('color');             // color canónico (colorLabel: "Negro", "Rosa Claro")
            $table->string('foto');              // ruta relativa en storage (WebP)
            $table->timestamps();
            $table->unique(['rubro', 'grupo', 'color']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_color');
    }
};

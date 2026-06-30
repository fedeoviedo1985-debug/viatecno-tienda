<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Changelog del proyecto (Dev/CEO): qué se fue haciendo, en lenguaje humano.
// Editable; se mantiene vivo con cada cambio relevante.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('changelog', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('tipo', 12)->default('nuevo');   // nuevo | mejora | arreglo
            $table->string('titulo', 160);
            $table->text('descripcion')->nullable();
            $table->timestamps();

            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('changelog');
    }
};

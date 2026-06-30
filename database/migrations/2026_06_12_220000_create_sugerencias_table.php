<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Sugerencias / wishlist: el cliente propone productos que le gustaría que la
// empresa traiga. Insumo de demanda para CEOs y vendedores.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sugerencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('cod_client', 6);
            $table->string('razon_social', 120)->default('');
            $table->string('cod_vended', 10)->nullable();   // snapshot, para el scoping del vendedor
            $table->string('texto', 500);
            $table->boolean('atendida')->default(false);
            $table->timestamps();

            $table->index('cod_vended');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sugerencias');
    }
};

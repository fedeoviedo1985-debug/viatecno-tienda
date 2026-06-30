<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tracking de comportamiento web (Fase E): login, búsqueda, interés en producto.
// Se acumula desde ya para alimentar métricas; los dashboards usan estos datos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20);            // login | busqueda | agregar
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->string('cod_client', 6)->nullable();
            $table->string('detalle', 120)->default('');   // término buscado / código del producto
            $table->timestamp('created_at')->nullable();

            $table->index(['tipo', 'created_at']);
            $table->index('detalle');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};

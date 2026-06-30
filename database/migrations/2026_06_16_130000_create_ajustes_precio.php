<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Modificador de precios: cada ajuste masivo (de un artículo a todo el catálogo)
// se registra acá con los precios ANTERIORES por artículo, para poder DESHACER.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes_precio', function (Blueprint $table) {
            $table->id();
            $table->string('alcance', 20);                       // todo | categoria | seleccion
            $table->string('referencia', 80)->nullable();        // categoría o "N artículos"
            $table->decimal('porcentaje', 7, 2);                 // con signo: +sube / -baja
            $table->unsignedInteger('cantidad')->default(0);     // artículos afectados
            $table->string('aplicado_por', 120)->nullable();
            $table->boolean('revertido')->default(false);
            $table->timestamp('revertido_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ajuste_precio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ajuste_precio_id')->constrained('ajustes_precio')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->decimal('precio_antes', 12, 4);
            $table->decimal('precio_despues', 12, 4);
            $table->index(['ajuste_precio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajuste_precio_items');
        Schema::dropIfExists('ajustes_precio');
    }
};

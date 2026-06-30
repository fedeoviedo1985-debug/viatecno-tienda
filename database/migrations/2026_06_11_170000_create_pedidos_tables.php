<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pedidos (Fase C). El pedido es una "solicitud sujeta a confirmación": la web NO
// toca Tango (eso es Fase F). Se congela el precio del momento (el dólar se mueve).
// Estados: en_espera -> en_armado -> en_chequeo -> listo. Los cambia solo Dev.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();          // P-00001
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->string('cod_client', 20)->index();        // denormalizado (usuario Tango)
            $table->string('razon_social')->nullable();
            $table->unsignedInteger('dolar');                 // cotización BNA congelada
            $table->unsignedBigInteger('total');              // pesos, congelado
            $table->unsignedInteger('unidades');              // total de unidades
            $table->string('estado', 20)->default('en_espera')->index();
            $table->timestamp('armado_inicio_at')->nullable();
            $table->timestamp('armado_fin_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pedido_lineas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('codigo', 40)->index();
            $table->string('descripcion');
            $table->string('rubro')->default('');
            $table->string('color', 60)->nullable();
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_usd', 12, 4);             // congelado
            $table->unsignedInteger('precio_pesos');          // congelado
            $table->unsignedBigInteger('subtotal');           // precio_pesos * cantidad
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_lineas');
        Schema::dropIfExists('pedidos');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Devoluciones / cambios / garantías (RMA, Fase C2). El cliente solicita; el back
// office (Dev) gestiona (autoriza/rechaza/resuelve). Política: reclamo 15 días,
// garantía 6 meses, repone o nota de crédito si no hay stock.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rmas', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 12);
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('cod_client', 6);
            $table->string('razon_social', 120)->default('');
            $table->string('cod_vended', 10)->nullable();        // snapshot, scoping del vendedor
            $table->string('tipo', 12)->default('devolucion');   // devolucion | cambio | garantia
            $table->string('comprobante', 40)->nullable();        // factura/remito relacionado
            $table->string('articulo', 160)->default('');
            $table->text('motivo');
            $table->string('estado', 12)->default('solicitada');  // solicitada | autorizada | rechazada | resuelta
            $table->string('resolucion', 14)->nullable();         // reposicion | cambio | nota_credito
            $table->text('nota')->nullable();                     // observación del back office
            $table->timestamp('resuelto_at')->nullable();
            $table->timestamps();

            $table->index('cod_vended');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rmas');
    }
};

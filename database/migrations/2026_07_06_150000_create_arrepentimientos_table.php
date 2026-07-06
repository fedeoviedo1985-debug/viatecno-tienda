<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Botón de Arrepentimiento (Res. 424/2020 Sec. Comercio): el consumidor revoca
// la compra dentro de los 10 días corridos. Cada solicitud genera una CONSTANCIA
// numerada (obligatoria) y queda visible para el staff en /gestion.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arrepentimientos', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();          // constancia AR-000001
            $table->string('nombre', 120);
            $table->string('email', 255);
            $table->string('telefono', 30)->nullable();
            $table->string('pedido_numero', 30)->nullable(); // nº de pedido si lo tiene
            $table->text('detalle');                         // qué compró / qué quiere revocar
            $table->timestamp('atendido_at')->nullable();    // el staff lo marca al gestionarlo
            $table->string('atendido_por', 60)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arrepentimientos');
    }
};

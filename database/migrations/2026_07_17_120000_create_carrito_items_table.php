<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Carrito PERSISTENTE colgado de la cuenta del cliente. Antes vivía solo en la
// sesión (caducaba a las 2 h y el cliente perdía lo cargado sin aviso). Ahora
// sobrevive a que caduque la sesión, cerrar el navegador y cambiar de dispositivo.
// Solo lo vacía el cliente o el envío del pedido. El `precio_ref` guarda el precio
// de lista al agregar, para avisar (sin tocar) si cambió mientras el carrito esperaba.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carrito_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('codigo', 20);
            $table->unsignedInteger('cantidad');
            $table->unsignedInteger('precio_ref')->nullable(); // precio de lista (pesos) al agregar
            $table->timestamps();

            $table->unique(['cliente_id', 'codigo']);
        });

        // Cupón aplicado al carrito del cliente (uno por carrito). Nullable.
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('carrito_cupon')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn('carrito_cupon');
        });
        Schema::dropIfExists('carrito_items');
    }
};

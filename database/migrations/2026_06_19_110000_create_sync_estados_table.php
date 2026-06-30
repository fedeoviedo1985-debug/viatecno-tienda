<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Registro de la última sincronización exitosa por dataset (clientes, productos,
// ventas, etc.). Sin esto, si el sync de Tango se caía, staff y clientes seguían
// viendo datos viejos como si estuvieran al día. El panel muestra "actualizado
// hace X" y alerta si pasó demasiado tiempo.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_estados', function (Blueprint $table) {
            $table->id();
            $table->string('dataset')->unique();   // Clientes | Productos | Ventas | ...
            $table->integer('filas')->nullable();
            $table->timestamp('corrido_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_estados');
    }
};

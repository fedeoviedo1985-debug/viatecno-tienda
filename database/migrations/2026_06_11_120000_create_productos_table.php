<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Catalogo de productos. El codigo espeja COD_ARTICU de Tango (join 100% validado).
// El PRECIO se guarda en USD (precio de venta, margen ya incluido); el precio en
// pesos lo calcula la web = precio_usd x dolar BNA del momento. (Tango no maneja
// precios reales; la fuente es el GENERADOR/Excel, y a futuro el panel admin.)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();        // COD_ARTICU
            $table->string('descripcion', 200);
            $table->string('rubro', 80)->index();          // rubro comercial del Excel
            $table->decimal('precio_usd', 12, 4);          // USD de venta (con margen)
            $table->integer('stock')->default(0);          // snapshot dep '01' (lo refresca el agente)
            $table->boolean('activo')->default(true);
            $table->boolean('destacado')->default(false);  // para carruseles (Novedades, etc.)
            $table->unsignedInteger('orden')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};

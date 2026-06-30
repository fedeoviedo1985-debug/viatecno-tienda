<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cupones de descuento (los manejan Dev y CEOs). Un cupón puede dar un % de
// descuento y/o envío gratis, condicionado a un monto mínimo del pedido.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cupones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->string('descripcion', 120)->default('');
            $table->decimal('porcentaje', 5, 2)->default(0);     // % de descuento (0 = ninguno)
            $table->boolean('envio_gratis')->default(false);
            $table->unsignedBigInteger('monto_minimo')->default(0); // superando X importe (pesos)
            $table->date('desde')->nullable();
            $table->date('hasta')->nullable();
            $table->unsignedInteger('usos_max')->nullable();       // null = ilimitado
            $table->unsignedInteger('usos')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cupones');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Padron de clientes mayoristas. Espeja GVA14 de Tango (fuente de verdad).
// El login usa cod_client como usuario y, en el primer ingreso, el CUIT como
// contrasena inicial (debe_cambiar_clave = true fuerza el cambio).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('cod_client', 6)->unique();      // usuario (COD_CLIENT Tango)
            $table->string('razon_social', 120);
            $table->string('cuit', 20);                      // pass inicial (normalizado, sin guiones)
            $table->unsignedSmallInteger('nro_lista')->nullable();
            $table->string('cod_vended', 10)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('password')->nullable();          // hash de la clave elegida por el cliente
            $table->boolean('debe_cambiar_clave')->default(true);
            $table->boolean('autorizado_web')->default(false); // porton de acceso (lo controla la empresa)
            $table->boolean('habilitado')->default(true);
            $table->timestamp('ultimo_ingreso_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('cod_vended');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};

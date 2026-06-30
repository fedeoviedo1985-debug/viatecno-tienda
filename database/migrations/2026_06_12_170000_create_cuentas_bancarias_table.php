<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cuentas bancarias de la empresa para que clientes y vendedores copien los datos
// de transferencia (CBU/CVU + alias) con un toque. Editable por el Dev.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuentas_bancarias', function (Blueprint $table) {
            $table->id();
            $table->string('banco', 60);
            $table->string('titular', 120)->default('');
            $table->string('cuit', 20)->default('');
            $table->string('tipo_cuenta', 60)->default('');   // "Cuenta Corriente $", etc.
            $table->string('numero', 60)->default('');         // nº de cuenta
            $table->string('clave_tipo', 5)->default('CBU');   // CBU | CVU
            $table->string('clave', 30)->default('');          // el CBU/CVU (lo que se copia)
            $table->string('alias', 60)->default('');          // el alias (lo que se copia)
            $table->string('nota', 120)->default('');          // sucursal u observación
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas_bancarias');
    }
};

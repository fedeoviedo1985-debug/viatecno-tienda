<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Permisos por cuenta para gestionar PEDIDOS y DEVOLUCIONES (mismo patrón que
// `puede_productos`): el Dev siempre puede; además el Dev puede habilitar a una cuenta
// puntual (ej. Federico, CEO) para avanzar/editar pedidos y gestionar devoluciones.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('puede_pedidos')->default(false)->after('puede_productos');
            $t->boolean('puede_devoluciones')->default(false)->after('puede_pedidos');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['puede_pedidos', 'puede_devoluciones']));
    }
};

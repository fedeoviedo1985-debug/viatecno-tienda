<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fase E — cimientos de roles del personal (tabla users).
// 'rol' ya existe (dev por defecto). Sumamos:
//  - cod_vended: para rol 'vendedor', su código de vendedor en Tango (02/10/13…).
//    Es el gancho del aislamiento de datos: el vendedor ve solo los clientes/pedidos
//    cuyo cliente.cod_vended coincide con el suyo.
//  - activo: para dar de baja a un miembro del staff sin borrarlo (no puede loguear).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('cod_vended', 10)->nullable()->after('rol');
            $table->boolean('activo')->default(true)->after('cod_vended');
            $table->index('cod_vended');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['cod_vended']);
            $table->dropColumn(['cod_vended', 'activo']);
        });
    }
};

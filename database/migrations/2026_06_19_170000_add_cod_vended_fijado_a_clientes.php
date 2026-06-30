<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Permite REASIGNAR la cartera de un cliente desde el panel (Dev) y que el cambio
// SOBREVIVA al sync de Tango: si cod_vended_fijado=true, ClienteSeeder no pisa el
// cod_vended con el de Tango (mismo patrón "web maestra" que autorizado_web/precio_fijado).
// Caso de uso: cuando un vendedor se va, su cartera se reasigna a otro sin esperar
// a que se corrija en Tango (si no, los clientes/pedidos/RMA quedan huérfanos).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->boolean('cod_vended_fijado')->default(false)->after('cod_vended');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn('cod_vended_fijado');
        });
    }
};

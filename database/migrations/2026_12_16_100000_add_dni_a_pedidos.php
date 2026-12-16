<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DNI del comprador: ARCA exige identificar al consumidor final desde cierto monto
// (config arca.monto_identificacion). Se pide en el checkout solo cuando hace falta.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $t) {
            $t->string('dni', 11)->nullable()->after('razon_social');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $t) {
            $t->dropColumn('dni');
        });
    }
};

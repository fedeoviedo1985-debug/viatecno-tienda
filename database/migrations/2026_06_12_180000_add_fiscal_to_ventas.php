<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Datos fiscales del comprobante (de GVA12) para reconstruir la factura de Marcas:
// CAE de AFIP, su vencimiento y el punto de venta. Tecnocel no los usa (null).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->string('cae', 20)->nullable()->after('signo');
            $table->date('cae_vto')->nullable()->after('cae');
            $table->string('pto_vta', 6)->nullable()->after('cae_vto');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropColumn(['cae', 'cae_vto', 'pto_vta']);
        });
    }
};

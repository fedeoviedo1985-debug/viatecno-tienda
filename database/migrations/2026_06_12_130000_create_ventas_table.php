<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Espejo de las VENTAS de Tango (GVA12) en la web — base del panel de vendedores,
// las comisiones (E3) y las métricas de CEO. Se llena con el job de LECTURA
// (export-ventas-tango.ps1 + VentaSeeder); la escritura a Tango NO va acá.
//
// empresa: 'marcas' (con factura, con IVA) | 'tecnocel' (sin factura).
// Solo comprobantes de VENTA (FAC/N/C/N/D); los recibos (REC) se excluyen.
// signo: +1 para FAC/N/D, -1 para N/C → los importes se agregan como importe*signo.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->string('empresa', 10);              // marcas | tecnocel
            $table->string('cod_client', 6);
            $table->string('cod_vended', 10)->nullable();
            $table->date('fecha_emis');
            $table->string('t_comp', 5);                // FAC | N/C | N/D
            $table->string('n_comp', 30);
            $table->decimal('importe', 14, 2);          // total con IVA
            $table->decimal('importe_iva', 14, 2)->default(0);
            $table->decimal('importe_neto', 14, 2);     // importe - iva (base de comisión Marcas)
            $table->smallInteger('signo')->default(1);  // +1 FAC/N/D, -1 N/C
            $table->timestamps();

            // Un comprobante es único por empresa + tipo + número (re-sync idempotente).
            $table->unique(['empresa', 't_comp', 'n_comp']);
            $table->index('cod_vended');
            $table->index('cod_client');
            $table->index('fecha_emis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};

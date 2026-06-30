<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Movimientos de cuenta corriente (de Tango GVA12: facturas, recibos, NC/ND).
// FAC/N/D = Debe; REC/N/C = Haber. Saldo corriente. El cliente ve la suya; el
// vendedor las de sus clientes. Separado de `ventas` (que es solo lo facturado).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cc_movimientos', function (Blueprint $table) {
            $table->id();
            $table->string('empresa', 10);              // marcas | tecnocel
            $table->string('cod_client', 6);
            $table->string('cod_vended', 10)->nullable();
            $table->date('fecha_emis');
            $table->string('t_comp', 5);                // FAC | REC | N/C | N/D
            $table->string('n_comp', 30);
            $table->string('estado', 6)->nullable();    // CAN | IMP | PEN | PAG | CTA
            $table->string('leyenda', 60)->nullable();  // medio de pago (TRANSFERENCIA, EFECTIVO…)
            $table->decimal('importe', 14, 2);          // magnitud
            $table->smallInteger('signo')->default(1);  // +1 Debe (FAC/ND), -1 Haber (REC/NC)
            $table->timestamps();

            $table->unique(['empresa', 't_comp', 'n_comp']);
            $table->index('cod_client');
            $table->index('cod_vended');
            $table->index('fecha_emis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cc_movimientos');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Renglones de los comprobantes de Tango (GVA53), para RECONSTRUIR el remito/
// presupuesto de Tecnocel (no fiscal, no se archiva como PDF). Se llena con el
// job de lectura (export-venta-lineas-tango.ps1 + VentaLineaSeeder).
// Para Marcas no hace falta reconstruir: la factura real está en GVA12DE_PDF.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venta_lineas', function (Blueprint $table) {
            $table->id();
            $table->string('empresa', 10);          // tecnocel (principalmente)
            $table->string('t_comp', 5);
            $table->string('n_comp', 30);
            $table->string('cod_articu', 20);
            $table->string('descripcion', 120)->default('');
            $table->decimal('cantidad', 14, 2)->default(0);
            $table->decimal('precio', 14, 2)->default(0);   // unitario neto
            $table->decimal('importe', 14, 2)->default(0);  // del renglón
            $table->timestamps();

            $table->index(['empresa', 't_comp', 'n_comp']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venta_lineas');
    }
};

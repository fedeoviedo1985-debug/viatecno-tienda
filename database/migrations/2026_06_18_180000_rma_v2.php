<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RMA v2: ata la devolución a una factura REAL (ventas/venta_lineas) con renglones
// propios (rma_lineas), evidencia fotográfica y flujo con recepción física antes
// de resolver. Reemplaza el RMA de texto libre por uno validado y anti-abuso.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rmas', function (Blueprint $table) {
            $table->string('empresa', 10)->nullable()->after('cod_vended');      // marcas | tecnocel
            $table->string('t_comp', 5)->nullable()->after('empresa');           // FAC | N/C ...
            $table->string('n_comp', 30)->nullable()->after('t_comp');           // nº de la factura
            $table->date('fecha_factura')->nullable()->after('n_comp');          // snapshot p/ plazo y mostrar
            $table->json('fotos')->nullable()->after('motivo');                  // evidencia (rutas storage)
            $table->timestamp('recibido_at')->nullable()->after('resuelto_at');  // verificación física
            $table->string('recibido_por', 60)->nullable()->after('recibido_at');
            $table->text('motivo')->nullable()->change();                        // ahora vive por línea
        });

        Schema::create('rma_lineas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rma_id')->constrained('rmas')->cascadeOnDelete();
            $table->string('cod_articu', 30);
            $table->string('descripcion', 160)->default('');
            $table->decimal('cantidad', 10, 2);                   // cantidad reclamada
            $table->decimal('cant_facturada', 10, 2)->default(0); // snapshot de la factura
            $table->string('motivo_cat', 16)->default('otro');    // falla|danado|equivocado|incompleto|otro
            $table->text('motivo_texto')->nullable();
            $table->string('resolucion_pref', 14)->default('nota_credito'); // lo que pide el cliente
            $table->string('resolucion_final', 14)->nullable();             // lo que define el staff
            $table->timestamps();

            $table->index('cod_articu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rma_lineas');
        Schema::table('rmas', function (Blueprint $table) {
            $table->dropColumn(['empresa', 't_comp', 'n_comp', 'fecha_factura', 'fotos', 'recibido_at', 'recibido_por']);
        });
    }
};

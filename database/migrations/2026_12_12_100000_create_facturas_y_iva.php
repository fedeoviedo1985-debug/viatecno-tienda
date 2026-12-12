<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Factura electrónica ARCA: alícuota de IVA por artículo (viene de Tango, STA11.COD_IVA),
// congelada en cada renglón del pedido, y la tabla de comprobantes emitidos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('iva_porcentaje', 4, 2)->default(21);
        });

        Schema::table('pedido_lineas', function (Blueprint $table) {
            $table->decimal('iva_porcentaje', 4, 2)->nullable();
        });

        Schema::create('facturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos');
            $table->string('entorno', 15);                       // homologacion | produccion
            $table->unsignedSmallInteger('tipo_cbte');           // 6 = Factura B, 1 = A, 8 = NC B
            $table->unsignedInteger('pto_vta');
            $table->unsignedBigInteger('numero')->nullable();    // se reserva ANTES de pedir el CAE
            $table->date('fecha')->nullable();
            $table->unsignedSmallInteger('doc_tipo')->default(99);   // 99 = consumidor final sin identificar
            $table->string('doc_nro', 20)->default('0');
            $table->unsignedSmallInteger('condicion_iva_receptor')->default(5);  // 5 = consumidor final
            $table->decimal('imp_total', 14, 2);
            $table->decimal('imp_neto', 14, 2);
            $table->decimal('imp_iva', 14, 2);
            $table->json('iva_detalle');                         // [{id, alicuota, base, importe}]
            $table->string('cae', 20)->nullable();
            $table->date('cae_vto')->nullable();
            $table->string('estado', 15)->default('pendiente')->index();  // pendiente|emitida|error|rechazada
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->text('ultimo_error')->nullable();
            $table->timestamp('emitida_at')->nullable();
            $table->timestamp('enviada_at')->nullable();         // mail al cliente
            $table->timestamps();

            $table->unique(['pedido_id', 'tipo_cbte', 'entorno']);
            $table->unique(['entorno', 'tipo_cbte', 'pto_vta', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturas');
        Schema::table('pedido_lineas', fn (Blueprint $t) => $t->dropColumn('iva_porcentaje'));
        Schema::table('productos', fn (Blueprint $t) => $t->dropColumn('iva_porcentaje'));
    }
};

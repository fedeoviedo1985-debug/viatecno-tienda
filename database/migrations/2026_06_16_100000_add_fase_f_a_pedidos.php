<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// FASE F — escritura de pedidos a Tango. El pedido se divide entre las dos bases:
//  - MARCAS  = con factura (IVA)         → cant_marcas
//  - TECNOCEL = sin factura (presupuesto) → cant_tecnocel
// Por defecto todo va a Marcas. `iva_quitado` (21|10,5|null) saca el IVA SOLO a la
// parte Tecnocel (a convenir, raro). Al subir a Tango se guarda el nº de pedido por
// base y la fecha (candado: subido_tango_at != null → pedido bloqueado).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedido_lineas', function (Blueprint $table) {
            $table->integer('cant_marcas')->nullable()->after('cantidad');     // unidades con factura
            $table->integer('cant_tecnocel')->default(0)->after('cant_marcas'); // unidades sin factura
        });

        // Backfill: los pedidos existentes van enteros a Marcas (default seguro).
        DB::statement('UPDATE pedido_lineas SET cant_marcas = cantidad WHERE cant_marcas IS NULL');

        Schema::table('pedidos', function (Blueprint $table) {
            $table->decimal('iva_quitado', 4, 2)->nullable()->after('envio_gratis'); // 21.00 | 10.50 | null
            $table->timestamp('subido_tango_at')->nullable()->after('iva_quitado');
            $table->string('tango_nro_marcas', 20)->nullable()->after('subido_tango_at');
            $table->string('tango_nro_tecnocel', 20)->nullable()->after('tango_nro_marcas');
        });
    }

    public function down(): void
    {
        Schema::table('pedido_lineas', function (Blueprint $table) {
            $table->dropColumn(['cant_marcas', 'cant_tecnocel']);
        });
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['iva_quitado', 'subido_tango_at', 'tango_nro_marcas', 'tango_nro_tecnocel']);
        });
    }
};

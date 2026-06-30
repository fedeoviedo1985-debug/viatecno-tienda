<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Reservas de stock real + reloj de 48 hs desde "Listo para abonar" + cartel de
// condiciones (decisión Lucas 2026-06-23). TODO aditivo y gobernado por el interruptor
// `reservas_stock_activo` (apagado por defecto): con el flag OFF la web se comporta igual
// que antes. Ver memoria reservas-stock-tecnocel.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $t) {
            // Unidades comprometidas por pedidos en vuelo. Lo OFRECIDO = stock − reservado.
            $t->unsignedInteger('reservado')->default(0)->after('stock');
        });

        Schema::table('pedidos', function (Blueprint $t) {
            // Arranca el reloj de 48 hs (precio + reserva) al pasar a "Listo para abonar".
            $t->timestamp('finalizado_at')->nullable()->after('armado_fin_at');
            // Hold de stock ya soltado (idempotencia): al cancelar o al subir a Tango.
            $t->timestamp('stock_liberado_at')->nullable()->after('finalizado_at');
            // Aceptación del cartel de condiciones (respaldo: cuándo + qué versión del texto).
            $t->timestamp('condiciones_aceptadas_at')->nullable()->after('stock_liberado_at');
            $t->string('condiciones_version', 16)->nullable()->after('condiciones_aceptadas_at');
        });

        Schema::table('pedido_lineas', function (Blueprint $t) {
            // Código del PRODUCTO real reservado (para liberar simétrico; null = no reservó).
            $t->string('codigo_stock')->nullable()->after('codigo');
        });
    }

    public function down(): void
    {
        Schema::table('productos', fn (Blueprint $t) => $t->dropColumn('reservado'));
        Schema::table('pedidos', fn (Blueprint $t) => $t->dropColumn([
            'finalizado_at', 'stock_liberado_at', 'condiciones_aceptadas_at', 'condiciones_version',
        ]));
        Schema::table('pedido_lineas', fn (Blueprint $t) => $t->dropColumn('codigo_stock'));
    }
};

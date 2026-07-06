<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Checkout retail: datos de ENVÍO elegidos por el cliente (método/costo/dirección,
// el costo se congela en el pedido) y rastro del PAGO de Mercado Pago (preferencia,
// payment id y estado). `pagado_at` YA existía (marcado manual del staff): el
// webhook de MP escribe el mismo campo → un solo concepto de "pagado".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('envio_metodo', 20)->nullable()->after('metodo_pago');
            $table->unsignedInteger('envio_costo')->default(0)->after('envio_metodo');
            $table->string('envio_direccion', 255)->nullable()->after('envio_costo');
            $table->string('envio_cp', 10)->nullable()->after('envio_direccion');

            $table->string('mp_preference_id', 100)->nullable()->after('envio_cp');
            $table->string('mp_init_point', 500)->nullable()->after('mp_preference_id');
            $table->string('mp_payment_id', 50)->nullable()->after('mp_init_point');
            $table->string('mp_status', 30)->nullable()->after('mp_payment_id');

            $table->index('mp_payment_id');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropIndex(['mp_payment_id']);
            $table->dropColumn(['envio_metodo', 'envio_costo', 'envio_direccion', 'envio_cp', 'mp_preference_id', 'mp_init_point', 'mp_payment_id', 'mp_status']);
        });
    }
};

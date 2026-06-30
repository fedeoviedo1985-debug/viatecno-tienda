<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cupón aplicado al pedido (descuento y/o envío gratis), congelado al confirmar.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('cupon_codigo', 40)->nullable()->after('total');
            $table->unsignedBigInteger('descuento')->default(0)->after('cupon_codigo');
            $table->boolean('envio_gratis')->default(false)->after('descuento');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['cupon_codigo', 'descuento', 'envio_gratis']);
        });
    }
};

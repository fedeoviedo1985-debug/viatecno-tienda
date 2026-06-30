<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Marca de PAGO de un pedido (decisión Lucas 2026-06-19). Hoy los pagos se cierran a
// mano y el sistema no registraba si un pedido estaba pagado. Esta marca es el cimiento
// de la "vigencia del precio congelado 48 hs": el reajuste por dólar solo puede afectar
// a los pedidos NO pagados.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('pagado_at')->nullable()->after('cancelado_por');
            $table->string('pagado_por', 20)->nullable()->after('pagado_at');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['pagado_at', 'pagado_por']);
        });
    }
};

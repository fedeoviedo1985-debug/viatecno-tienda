<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Vigencia del precio congelado (decisión Lucas 2026-06-19): el precio de un pedido
// queda garantizado 48 hs desde que se confirma (o desde el último reajuste). Pasado
// ese plazo SIN pago, si el dólar varió >10% se reajusta automáticamente. reajustado_at
// marca el último reajuste y reinicia la ventana de 48 hs.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('reajustado_at')->nullable()->after('pagado_por');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn('reajustado_at');
        });
    }
};

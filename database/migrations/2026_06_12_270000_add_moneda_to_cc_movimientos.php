<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cuenta corriente BI-MONEDA. En Tango cada cuenta opera en UNA sola moneda,
// definida por el prefijo del código de cliente:
//  - PESOS: código 0xxxx → saldo = Σ(importe × signo)
//  - DÓLARES ("opera en moneda extranjera"): código 1xxxx → saldo EN USD =
//    Σ(importe/cotiz × signo). El `importe` en pesos es el cambio del día y NO se
//    puede sumar entre fechas; por eso se guarda `importe_usd` ya convertido.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cc_movimientos', function (Blueprint $table) {
            $table->string('moneda', 3)->default('ARS')->after('empresa');     // ARS | USD
            $table->decimal('cotiz', 14, 4)->nullable()->after('importe');     // cotización del día (USD)
            $table->decimal('importe_usd', 14, 2)->default(0)->after('cotiz'); // importe/cotiz redondeado a centavos (como Tango guarda el USD por comprobante)

            $table->index(['moneda', 'cod_client']);
        });
    }

    public function down(): void
    {
        Schema::table('cc_movimientos', function (Blueprint $table) {
            $table->dropIndex(['moneda', 'cod_client']);
            $table->dropColumn(['moneda', 'cotiz', 'importe_usd']);
        });
    }
};

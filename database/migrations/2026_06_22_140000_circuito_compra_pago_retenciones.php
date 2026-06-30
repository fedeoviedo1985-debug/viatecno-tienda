<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Circuito de compra (CLIENTES.md) — Fase 2: el cliente NOTIFICA el pago (sube el
// comprobante de la transferencia) y, si es agente de retención, carga retenciones
// (SUSS/IIBB/IVA/Ganancias con monto + comprobante). El staff lo ve y confirma.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->timestamp('pago_notificado_at')->nullable()->after('pagado_por');
            $table->string('pago_comprobante')->nullable()->after('pago_notificado_at');   // ruta privada (img/pdf)
            $table->string('pago_referencia', 120)->nullable()->after('pago_comprobante');  // nº de transferencia / banco
            $table->json('retencion_comprobantes')->nullable()->after('pago_referencia');   // rutas privadas de los certificados
        });

        Schema::create('retenciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained()->cascadeOnDelete();
            $table->string('tipo', 20);            // suss | iibb | iva | ganancias
            $table->unsignedBigInteger('monto');   // pesos
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retenciones');
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['pago_notificado_at', 'pago_comprobante', 'pago_referencia', 'retencion_comprobantes']);
        });
    }
};

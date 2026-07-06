<?php

use App\Http\Controllers\Api\AgentePedidosController;
use App\Http\Controllers\Api\AgenteSyncController;
use App\Http\Controllers\Api\MercadoPagoWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook de pagos de Mercado Pago (sin CSRF por ser ruta API; la seguridad es
// la FIRMA x-signature, verificada fail-closed en el controller).
Route::post('/webhooks/mercadopago', MercadoPagoWebhookController::class)->name('webhooks.mercadopago');

// API del AGENTE LAN (puente Tango↔web). El agente corre en la LAN (único con
// acceso a Tango) y le empuja a la web los datos de LECTURA por estos endpoints,
// autenticado por token Bearer compartido (AGENTE_LAN_TOKEN). Ver docs/deploy-vps.md.
//
// Mitad A (lectura) — Tango → web:
//   POST /api/agente/sync/{dataset}   recibe un dataset (gzip opcional) y corre su seeder
// Mitad B (escritura, pendiente):
//   GET  /api/agente/pedidos-pendientes
//   POST /api/agente/pedidos/{id}/subido
Route::middleware('agente')->prefix('agente')->group(function () {
    Route::post('/sync/{dataset}', [AgenteSyncController::class, 'recibir'])->name('api.agente.sync');
    Route::get('/pedidos-pendientes', [AgentePedidosController::class, 'pendientes'])->name('api.agente.pedidos.pendientes');
    Route::post('/pedidos/{pedido}/subido', [AgentePedidosController::class, 'marcarSubido'])->name('api.agente.pedidos.subido');
    // El agente baja el último backup de la BD para guardarlo OFFSITE en la LAN (.100).
    Route::get('/backup', [AgenteSyncController::class, 'backup'])->name('api.agente.backup');
    // ...y el de las FOTOS (storage/app/public), mismo mecanismo y token.
    Route::get('/backup-fotos', [AgenteSyncController::class, 'backupFotos'])->name('api.agente.backup-fotos');
});

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Vigencia del precio congelado: revisa pedidos impagos vencidos (48h) y los reajusta
// si el dólar varió >10%. En la LAN/piloto lo dispara el Task Scheduler (registrar-tareas.ps1);
// en el VPS lo cubre `schedule:run`. Corre cada hora.
// Via Tecno (12/12/2026): NO se programa. Es lógica mayorista (precio en dólares) y Via Tecno vende
// en pesos; en el VPS nunca corrió (no había cron). Se deja el comando para correrlo a mano si hiciera falta.
// Schedule::command('pedidos:reajustar-dolar')->hourly()->withoutOverlapping();

// Factura electrónica ARCA: emite las facturas de los pedidos pagados (y reintenta las que
// fallaron) y las manda al cliente. Sin ARCA_HABILITADO no hace nada.
Schedule::command('arca:emitir')->everyMinute()->withoutOverlapping(10);

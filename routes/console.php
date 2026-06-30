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
Schedule::command('pedidos:reajustar-dolar')->hourly()->withoutOverlapping();

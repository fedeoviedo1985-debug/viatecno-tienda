<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // nginx termina HTTPS y reenvía por fastcgi desde el MISMO host: confiar solo
        // en el proxy local (127.0.0.1/::1), no en cualquiera. La detección de HTTPS no
        // depende de esto (viene del fastcgi param HTTPS de nginx), así que pinearlo es
        // seguro y evita que se puedan falsear los headers X-Forwarded-* desde afuera.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // Fuerza el cambio de la clave inicial (CUIT) y corta el acceso de cuentas
        // bloqueadas/desactivadas en CADA request (no solo al loguear). CabecerasSeguridad
        // agrega los headers de protección del navegador (HSTS, anti-clickjacking, etc.).
        $middleware->web(append: [
            \App\Http\Middleware\AsegurarClienteActivo::class,
            \App\Http\Middleware\AsegurarStaffActivo::class,
            \App\Http\Middleware\AsegurarClaveCambiada::class,
            \App\Http\Middleware\AsegurarClaveStaff::class,
            \App\Http\Middleware\HtmlSinCache::class,
            \App\Http\Middleware\CabecerasSeguridad::class,
        ]);

        // Invitados: el panel interno manda a su propio login; el resto, al de clientes.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('gestion/*')
            ? route('gestion.login')
            : route('login'));

        // El nº de Tango lleva un ESPACIO inicial (lugar de la letra) que es
        // significativo; que TrimStrings no lo coma cuando el agente lo reporta.
        $middleware->trimStrings(except: ['nro']);

        // Restricción por rol del staff (Fase E): 'rol:dev', 'rol:dev,ceo', etc.
        $middleware->alias([
            'rol' => \App\Http\Middleware\EnsureRol::class,
            'agente' => \App\Http\Middleware\AutenticarAgente::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

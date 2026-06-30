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
        // Detrás de un túnel/proxy (cloudflared, nginx) que termina HTTPS y reenvía a
        // localhost: confiar en los headers X-Forwarded-* para detectar bien el esquema
        // (https) y armar URLs/cookies correctas. Seguro acá porque /__debug-login está
        // blindado aparte (no depende de la IP confiable).
        $middleware->trustProxies(at: '*');

        // Fuerza el cambio de la clave inicial (CUIT) y corta el acceso de cuentas
        // bloqueadas/desactivadas en CADA request (no solo al loguear).
        $middleware->web(append: [
            \App\Http\Middleware\AsegurarClienteActivo::class,
            \App\Http\Middleware\AsegurarStaffActivo::class,
            \App\Http\Middleware\AsegurarClaveCambiada::class,
            \App\Http\Middleware\AsegurarClaveStaff::class,
            \App\Http\Middleware\HtmlSinCache::class,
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

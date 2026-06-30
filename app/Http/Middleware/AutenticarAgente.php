<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Autentica al AGENTE LAN (puente Tango↔web) por token Bearer compartido
// (AGENTE_LAN_TOKEN). Sin token configurado en la web → rechaza TODO (fail-safe).
// Comparación en tiempo constante para no filtrar el token por timing.
class AutenticarAgente
{
    public function handle(Request $request, Closure $next): Response
    {
        $esperado = (string) config('services.agente.token');
        $recibido = (string) $request->bearerToken();

        if ($esperado === '' || $recibido === '' || ! hash_equals($esperado, $recibido)) {
            abort(401, 'Agente no autorizado.');
        }

        return $next($request);
    }
}

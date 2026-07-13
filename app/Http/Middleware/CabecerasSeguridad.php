<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Cabeceras de seguridad (defensa en profundidad) que el navegador aplica en
// cada respuesta: anti-clickjacking, anti-MIME-sniffing, política de referrer y
// HSTS (forzar HTTPS). NO se pone Content-Security-Policy estricta a propósito:
// Livewire/Alpine usan scripts inline y un CSP sin nonces los rompería; queda
// como mejora futura (CSP con nonces). Estos headers no afectan el funcionamiento.
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Solo tiene sentido en respuestas del navegador (no en descargas/binarios).
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // HSTS: el navegador recuerda usar HTTPS por un año. Solo si ya vino por HTTPS
        // (nunca sobre http, para no bloquear el sitio si se probara sin certificado).
        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}

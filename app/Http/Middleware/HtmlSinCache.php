<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Las PÁGINAS HTML no se cachean (siempre revalidan): así el navegador trae
// el HTML fresco con los hashes de asset ACTUALES y no queda pegado a una
// versión vieja (que rompía CSS/JS cuando un rebuild borra los hashes previos).
// Los assets /build/* son hasheados → se siguen cacheando solos, no se tocan.
class HtmlSinCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $tipo = $response->headers->get('Content-Type', '');
        if (str_contains($tipo, 'text/html')) {
            $response->headers->set('Cache-Control', 'no-cache, must-revalidate, private');
        }

        return $response;
    }
}

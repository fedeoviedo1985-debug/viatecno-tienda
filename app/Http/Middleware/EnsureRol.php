<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Restringe rutas del panel interno por rol del staff (Fase E).
// Uso: ->middleware('rol:dev')  o  ->middleware('rol:dev,ceo').
// Asume que la ruta ya pasó por auth:staff (el usuario interno está logueado).
class EnsureRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::guard('staff')->user();

        if (! $user || ! in_array($user->rol, $roles, true)) {
            abort(403, 'No tenés permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}

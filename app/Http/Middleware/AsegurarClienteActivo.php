<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Corta el acceso de un cliente que fue BLOQUEADO (autorizado_web=false) o dado de
// baja (habilitado=false) MIENTRAS tenía la sesión abierta. Antes esos flags se
// chequeaban solo al loguear: un cliente bloqueado seguía navegando/comprando hasta
// cerrar sesión. Acá se revalida en cada request (el guard recarga el modelo de la
// BD), así el bloqueo del panel surte efecto al instante.
class AsegurarClienteActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $cliente = Auth::guard('web')->user();

        if ($cliente && (! $cliente->autorizado_web || ! $cliente->habilitado)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            session()->flash('error', 'Tu cuenta fue deshabilitada para la tienda web. Comunicate con tu vendedor.');

            return redirect()->route('login');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Corta el acceso de un miembro del staff DESACTIVADO (users.activo=false) que tenía
// la sesión abierta. Antes 'activo' se chequeaba solo en el login del staff: un
// vendedor/CEO desactivado seguía operando (con poder de escritura sobre datos de
// muchos clientes) hasta cerrar sesión. Acá se revalida en cada request.
class AsegurarStaffActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = Auth::guard('staff')->user();

        if ($staff && ! $staff->activo) {
            Auth::guard('staff')->logout();
            session()->flash('error', 'Tu cuenta fue desactivada. Comunicate con el administrador.');

            return redirect()->route('gestion.login');
        }

        return $next($request);
    }
}

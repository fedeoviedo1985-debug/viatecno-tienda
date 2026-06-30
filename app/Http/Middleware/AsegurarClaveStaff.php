<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Igual que AsegurarClaveCambiada pero para el STAFF (guard 'staff'): si un miembro
// del personal todavía tiene la clave inicial sin cambiar, lo fuerza a la pantalla
// de cambio antes de poder usar el panel. Deja pasar la propia pantalla de cambio,
// el logout del staff y las requests de Livewire (/livewire/update) — sin esto último
// el form de cambio (camino con JS) quedaría bloqueado en bucle.
class AsegurarClaveStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = Auth::guard('staff')->user();

        if ($staff && $staff->debe_cambiar_clave) {
            if (! $request->routeIs('gestion.cambiar-clave*')
                && ! $request->routeIs('gestion.logout')
                && ! $request->is('livewire/*')) {
                return redirect()->route('gestion.cambiar-clave');
            }
        }

        return $next($request);
    }
}

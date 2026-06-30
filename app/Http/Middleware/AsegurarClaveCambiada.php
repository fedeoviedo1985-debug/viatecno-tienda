<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Si el cliente logueado todavia no cambio su clave inicial (CUIT), lo
// fuerza a la pantalla de cambio antes de poder usar el resto del sitio.
class AsegurarClaveCambiada
{
    public function handle(Request $request, Closure $next): Response
    {
        // Guard 'web' EXPLÍCITO (no el default): así nunca se cruza con un staff
        // logueado (su guard es 'staff'); de ese lado fuerza AsegurarClaveStaff.
        $cliente = Auth::guard('web')->user();
        if ($cliente && $cliente->debe_cambiar_clave) {
            // Dejar pasar: la pantalla de cambio (GET) y su POST de fallback nativo
            // (cambiar-clave.store), el logout, y LAS REQUESTS DE LIVEWIRE
            // (/livewire/update). Sin esto último, el form de cambio por Livewire
            // (el camino normal con JS) postea a /livewire/update y el middleware lo
            // redirige (302) ANTES de correr guardar() → el cliente nunca podía cambiar
            // la clave por la vía normal (quedaba en bucle; solo andaba el fallback sin JS).
            // El cliente con la clave sin cambiar solo tiene cargado el componente de
            // cambio (las demás páginas están bloqueadas), así que abrir /livewire/* es seguro.
            if (! $request->routeIs('cambiar-clave*') && ! $request->routeIs('logout') && ! $request->is('livewire/*')) {
                return redirect()->route('cambiar-clave');
            }
        }

        return $next($request);
    }
}

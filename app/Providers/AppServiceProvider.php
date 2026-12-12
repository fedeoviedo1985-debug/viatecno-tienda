<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Factura electrónica: cliente real de WSFEv1 (en tests se reemplaza por un doble).
        $this->app->bind(\App\Support\Arca\ClienteWsfe::class, \App\Support\Arca\Wsfe::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Acceso a la gestión/importación de productos: Dev siempre, o cuenta con permiso.
        Gate::define('gestionar-productos', fn (User $user) => $user->puedeGestionarProductos());

        // Ver/editar PRECIOS de venta y costos: como gestionar-productos pero NUNCA un
        // vendedor. Un vendedor con `puede_productos` gestiona catálogo/disponibilidad/
        // fotos, pero NO ve ni toca precios ni costos.
        Gate::define('ver-precios', fn (User $user) => $user->puedeGestionarProductos() && ! $user->esVendedor());

        // Rutas de Livewire en path LIMPIO y estándar. Por defecto Livewire 3 usa
        // un prefijo con hash de APP_KEY (/livewire-xxxx/update) que algunos
        // bloqueadores (Brave Shields, uBlock) toman por "beacon" de tracking y
        // bloquean/mutilan el POST → el componente nunca recibe la respuesta.
        // El path estándar /livewire/update no lo toca ningún bloqueador.
        Livewire::setUpdateRoute(fn ($handle) => Route::post('/livewire/update', $handle)->middleware('web'));
        Livewire::setScriptRoute(fn ($handle) => Route::get('/livewire/livewire.js', $handle));

        // SEGURIDAD: las llamadas Livewire (/livewire/update) NO re-aplican el
        // middleware de rol por defecto, solo auth. Sin esto, una acción de un
        // componente gateado por `rol:dev`/`rol:ceo` (personal, contenido, banners,
        // cupones, comisiones, ganancias, costos) podía ejecutarse en un update sin
        // re-validar el rol. Marcando EnsureRol como persistente, `rol:*` se vuelve a
        // aplicar en cada update igual que en la carga de la página. (`can:` ya es
        // persistente de fábrica, así que productos/precios/fotos ya estaban cubiertos.)
        Livewire::addPersistentMiddleware([\App\Http\Middleware\EnsureRol::class]);
    }
}

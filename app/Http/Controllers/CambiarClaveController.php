<?php

namespace App\Http\Controllers;

use App\Support\CambioClave;
use Illuminate\Http\Request;

// Fallback HTML nativo del cambio de clave: procesa un POST de formulario común,
// SIN depender de Livewire/JS. Es la red de seguridad del onboarding obligatorio:
// si los assets fallan (JS muerto), el cliente igual puede cambiar su clave y salir
// del sitio en vez de quedar atrapado. El camino normal sigue siendo el componente.
class CambiarClaveController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(CambioClave::REGLAS, CambioClave::MENSAJES);

        if ($error = CambioClave::aplicar($request->user(), $request->string('nueva')->toString())) {
            return back()->withErrors(['nueva' => $error]);
        }

        return redirect()->route('home')->with('ok', 'Listo, tu contraseña quedó actualizada.');
    }
}

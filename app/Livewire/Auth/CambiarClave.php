<?php

namespace App\Livewire\Auth;

use App\Support\CambioClave;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

// Cambio de contrasena. En el primer ingreso es OBLIGATORIO (el middleware
// AsegurarClaveCambiada no deja navegar el resto del sitio hasta cambiarla).
class CambiarClave extends Component
{
    #[Validate('required|string|min:8|max:64')]
    public string $nueva = '';

    #[Validate('required|same:nueva')]
    public string $repetir = '';

    public function guardar()
    {
        $this->validate(CambioClave::REGLAS, CambioClave::MENSAJES);

        if ($error = CambioClave::aplicar(Auth::user(), $this->nueva)) {
            $this->addError('nueva', $error);
            return;
        }

        session()->flash('ok', 'Listo, tu contraseña quedó actualizada.');

        // Recarga COMPLETA (sin wire:navigate): cierra el onboarding con estado y
        // assets limpios, evitando quedar pegado por una sesión Livewire vieja.
        return $this->redirect(route('home'));
    }

    public function render()
    {
        return view('livewire.auth.cambiar-clave');
    }
}

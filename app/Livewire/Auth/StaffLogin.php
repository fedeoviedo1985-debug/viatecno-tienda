<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

// Login del personal interno (guard 'staff', tabla users). Separado del login de
// clientes. Hoy lo usa el Dev para gestionar los estados de los pedidos.
class StaffLogin extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public function login()
    {
        $this->validate();

        // Anti fuerza bruta: 5 intentos por (email+IP), después bloquea un minuto.
        $clave = 'staff-login:' . Str::lower(trim($this->email)) . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Esperá ' . RateLimiter::availableIn($clave) . ' segundos y probá de nuevo.',
            ]);
        }

        if (! Auth::guard('staff')->attempt(['email' => $this->email, 'password' => $this->password, 'activo' => true])) {
            RateLimiter::hit($clave, 60);
            throw ValidationException::withMessages([
                'email' => 'Credenciales incorrectas o cuenta deshabilitada.',
            ]);
        }

        RateLimiter::clear($clave);
        session()->regenerate();

        $staff = Auth::guard('staff')->user();
        if ($staff->debe_cambiar_clave) {
            return $this->redirect(route('gestion.cambiar-clave'));
        }

        return $this->redirect(route($staff->rutaInicio()), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.staff-login');
    }
}

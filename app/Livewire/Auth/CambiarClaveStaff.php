<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Validate;
use Livewire\Component;

// Cambio de clave del STAFF. Obligatorio en el primer ingreso / tras un reset
// (el middleware AsegurarClaveStaff no deja usar el panel hasta cambiarla).
class CambiarClaveStaff extends Component
{
    #[Validate('required|string|min:8|max:64')]
    public string $nueva = '';

    #[Validate('required|same:nueva')]
    public string $repetir = '';

    public function guardar()
    {
        $this->validate([
            'nueva'   => 'required|string|min:8|max:64',
            'repetir' => 'required|same:nueva',
        ], [
            'nueva.required' => 'Ingresá una nueva contraseña.',
            'nueva.min'      => 'La contraseña debe tener al menos 8 caracteres.',
            'repetir.same'   => 'Las contraseñas no coinciden.',
        ]);

        $staff = Auth::guard('staff')->user();

        // No dejar "cambiar" a la misma clave (típicamente la inicial 'tecnocel').
        if (Hash::check($this->nueva, $staff->password)) {
            $this->addError('nueva', 'Elegí una contraseña distinta a la actual.');

            return;
        }

        $staff->forceFill([
            'password'           => $this->nueva,   // cast 'hashed'
            'debe_cambiar_clave' => false,
        ])->save();

        session()->flash('ok', 'Listo, tu contraseña quedó actualizada.');

        return $this->redirect(route($staff->rutaInicio()));
    }

    public function render()
    {
        return view('livewire.auth.cambiar-clave-staff');
    }
}

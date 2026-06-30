<?php

namespace App\Livewire\Auth;

use App\Models\Cliente;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// Pantalla del enlace del mail: el cliente crea su contraseña nueva (token + cod
// vienen por la URL). Usa el broker 'clientes' (token indexado por cod_client).
class RestablecerClave extends Component
{
    public string $token = '';
    public string $cod = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $listo = false;

    public function mount(string $token = '', string $cod = ''): void
    {
        $this->token = $token;
        $this->cod = $cod;
    }

    public function restablecer(): void
    {
        $this->validate([
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required'  => 'Ingresá una contraseña.',
            'password.min'       => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $status = Password::broker('clientes')->reset(
            [
                'cod_client'            => $this->cod,
                'password'              => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token'                 => $this->token,
            ],
            function (Cliente $cliente, string $password) {
                $cliente->forceFill(['password' => $password, 'debe_cambiar_clave' => false])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $this->listo = true;

            return;
        }

        throw ValidationException::withMessages([
            'password' => 'El enlace venció o no es válido. Pedí uno nuevo desde "Olvidé mi contraseña".',
        ]);
    }

    public function render()
    {
        return view('livewire.auth.restablecer-clave');
    }
}

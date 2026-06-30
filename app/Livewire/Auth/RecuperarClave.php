<?php

namespace App\Livewire\Auth;

use App\Models\Cliente;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// "Olvidé mi contraseña": el cliente pone su número de cliente y, si tiene email
// cargado, le mandamos un enlace para crear una contraseña nueva (token por 60 min).
class RecuperarClave extends Component
{
    public string $codigo = '';

    /** Email enmascarado al que se envió (se usa para el mensaje de éxito). */
    public string $emailMasked = '';

    public function enviar(): void
    {
        $this->validate(['codigo' => 'required|string'], ['codigo.required' => 'Ingresá tu número de cliente.']);

        $cod = Cliente::normalizarCodigo($this->codigo);

        // Anti-abuso: 5 pedidos por (cliente+IP); después espera.
        $rk = 'recuperar:' . $cod . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($rk, 5)) {
            throw ValidationException::withMessages(['codigo' => 'Demasiados intentos. Esperá ' . RateLimiter::availableIn($rk) . ' segundos.']);
        }
        RateLimiter::hit($rk, 60);

        $cliente = Cliente::where('cod_client', $cod)->first();
        if (! $cliente) {
            throw ValidationException::withMessages(['codigo' => 'No encontramos ese número de cliente.']);
        }
        if (blank($cliente->email)) {
            throw ValidationException::withMessages([
                'codigo' => 'Tu cuenta no tiene un email cargado. Pedile a tu vendedor que te resetee la contraseña.',
            ]);
        }

        Password::broker('clientes')->sendResetLink(['cod_client' => $cod]);
        RateLimiter::clear($rk);
        $this->emailMasked = $this->mascarar($cliente->email);
    }

    private function mascarar(string $email): string
    {
        [$u, $d] = array_pad(explode('@', $email, 2), 2, '');
        $u = mb_strlen($u) <= 2
            ? mb_substr($u, 0, 1) . '*'
            : mb_substr($u, 0, 2) . str_repeat('*', max(1, mb_strlen($u) - 2));

        return $u . '@' . $d;
    }

    public function render()
    {
        return view('livewire.auth.recuperar-clave');
    }
}

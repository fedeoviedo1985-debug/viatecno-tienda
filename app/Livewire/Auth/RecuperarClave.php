<?php

namespace App\Livewire\Auth;

use App\Models\Cliente;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// "Olvidé mi contraseña": el cliente pone su EMAIL (retail) o su número de
// cliente (mayorista) y le mandamos un enlace para crear una contraseña nueva
// (token por 60 min). El broker sigue indexado por cod_client.
class RecuperarClave extends Component
{
    public string $codigo = '';

    /** Email enmascarado al que se envió (se usa para el mensaje de éxito). */
    public string $emailMasked = '';

    public function enviar(): void
    {
        $this->validate(['codigo' => 'required|string'], ['codigo.required' => 'Ingresá tu email o tu número de cliente.']);

        // Anti-abuso: 5 pedidos por (identificador+IP); después espera.
        $rk = 'recuperar:' . mb_strtolower(trim($this->codigo)) . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($rk, 5)) {
            throw ValidationException::withMessages(['codigo' => 'Demasiados intentos. Esperá ' . RateLimiter::availableIn($rk) . ' segundos.']);
        }
        RateLimiter::hit($rk, 60);

        // Email (retail) o nº de cliente (mayorista) en el mismo campo, igual que el login.
        if (str_contains($this->codigo, '@')) {
            $cliente = Cliente::where('email', mb_strtolower(trim($this->codigo)))
                ->orderByDesc('es_retail')   // ante emails repetidos del padrón viejo, gana la cuenta retail
                ->first();
            if (! $cliente) {
                throw ValidationException::withMessages(['codigo' => 'No encontramos una cuenta con ese email.']);
            }
        } else {
            $cliente = Cliente::where('cod_client', Cliente::normalizarCodigo($this->codigo))->first();
            if (! $cliente) {
                throw ValidationException::withMessages(['codigo' => 'No encontramos ese número de cliente.']);
            }
        }

        if (blank($cliente->email)) {
            throw ValidationException::withMessages([
                'codigo' => 'Tu cuenta no tiene un email cargado. Escribinos por WhatsApp y te ayudamos.',
            ]);
        }

        Password::broker('clientes')->sendResetLink(['cod_client' => $cliente->cod_client]);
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

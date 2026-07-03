<?php

namespace App\Livewire\Auth;

use App\Models\Cliente;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

// Login unificado: los clientes RETAIL entran con su EMAIL; los mayoristas
// siguen entrando con su nº de cliente (contraseña inicial = CUIT). El registro
// retail vive en /registro.
class Login extends Component
{
    #[Validate('required|string')]
    public string $codigo = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $recordar = false;

    public function login()
    {
        $this->validate();

        // Anti fuerza bruta: los nº de cliente son secuenciales y la clave inicial es
        // el CUIT, así que sin límite serían adivinables. 5 intentos por (cliente+IP);
        // después se bloquea un minuto.
        $clave = 'login:' . Str::lower(trim($this->codigo)) . '|' . request()->ip();
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            throw ValidationException::withMessages([
                'codigo' => 'Demasiados intentos. Esperá ' . RateLimiter::availableIn($clave) . ' segundos y probá de nuevo.',
            ]);
        }

        // Email → puede haber más de una cuenta con ese email (padrón viejo de
        // Tango): se prueba la clave contra cada una y gana la que coincide.
        // Nº de cliente → un único candidato, como siempre.
        if (str_contains($this->codigo, '@')) {
            $codigos = Cliente::where('email', mb_strtolower(trim($this->codigo)))
                ->orderByDesc('es_retail')   // ante empate, prioriza la cuenta retail
                ->limit(5)
                ->pluck('cod_client')
                ->all();
        } else {
            $codigos = [Cliente::normalizarCodigo($this->codigo)];
        }

        // La clave se prueba TAL CUAL primero: las contraseñas definitivas tienen
        // letras y no se deben tocar. Como fallback, si lo tipeado PARECE un CUIT
        // (solo números, guiones, puntos o espacios), se reintenta con los dígitos
        // solos → así el PRIMER ingreso tolera el CUIT escrito con guiones, sin
        // romper las contraseñas alfanuméricas.
        $intentos = [$this->password];
        $digitos = preg_replace('/\D/', '', $this->password);
        if ($digitos !== '' && $digitos !== $this->password && preg_match('/^[\d.\-\s]+$/', $this->password)) {
            $intentos[] = $digitos;
        }

        $autenticado = false;
        foreach ($codigos as $cod) {
            foreach ($intentos as $pass) {
                if (Auth::attempt([
                    'cod_client'     => $cod,
                    'password'       => $pass,
                    'autorizado_web' => true,
                    'habilitado'     => true,
                ], $this->recordar)) {
                    $autenticado = true;
                    break 2;
                }
            }
        }

        if (! $autenticado) {
            RateLimiter::hit($clave, 60);   // cuenta el intento fallido (decae en 60s)

            // Distinguir "cuenta bloqueada" de "credenciales incorrectas": si las
            // credenciales SON válidas pero la empresa deshabilitó el acceso web,
            // avisar claro (no mandarlo a resetear una clave que está bien).
            foreach (Cliente::whereIn('cod_client', $codigos)->get() as $cliente) {
                if (! $cliente->autorizado_web || ! $cliente->habilitado) {
                    foreach ($intentos as $pass) {
                        if (Hash::check($pass, $cliente->password ?? '')) {
                            throw ValidationException::withMessages([
                                'codigo' => 'Tu cuenta está deshabilitada para la tienda web. Comunicate con nosotros.',
                            ]);
                        }
                    }
                }
            }

            throw ValidationException::withMessages([
                'codigo' => 'Email/nº de cliente o contraseña incorrectos.',
            ]);
        }

        RateLimiter::clear($clave);   // login OK → resetea el contador
        session()->regenerate();

        $cliente = Auth::user();
        $cliente->forceFill(['ultimo_ingreso_at' => now()])->save();
        \App\Support\Tracking::registrar('login');

        // Recarga COMPLETA (sin wire:navigate) en el onboarding: garantiza assets
        // frescos en la pantalla siguiente aunque el cliente venga con algo cacheado.
        if ($cliente->debe_cambiar_clave) {
            return $this->redirect(route('cambiar-clave'));
        }

        return $this->redirectIntended(route('home'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}

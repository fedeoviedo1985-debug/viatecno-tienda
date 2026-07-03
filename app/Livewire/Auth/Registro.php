<?php

namespace App\Livewire\Auth;

use App\Models\Cliente;
use App\Support\Carrito;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// Registro RETAIL (consumidor final): nombre + email + clave. Crea un Cliente
// serie W##### (fuera del padrón de Tango), lo loguea y lo devuelve al carrito
// si venía comprando. Los mayoristas siguen entrando con su nº de cliente.
class Registro extends Component
{
    public string $nombre = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    protected function rules(): array
    {
        return [
            'nombre'   => 'required|string|min:3|max:120',
            'email'    => 'required|email:filter|max:255',
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    protected array $validationAttributes = [
        'nombre'   => 'nombre',
        'email'    => 'email',
        'password' => 'contraseña',
    ];

    public function registrar()
    {
        $this->validate();

        // Anti abuso: 5 registros por IP por hora alcanzan para humanos de sobra.
        $claveRl = 'registro:' . request()->ip();
        if (RateLimiter::tooManyAttempts($claveRl, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados registros seguidos. Probá de nuevo en unos minutos.',
            ]);
        }
        RateLimiter::hit($claveRl, 3600);

        $email = mb_strtolower(trim($this->email));

        // Un email = una cuenta (incluye los emails del padrón mayorista: si tu
        // email ya está asociado a una cuenta de empresa, ingresá con esa).
        if (Cliente::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Ya existe una cuenta con ese email. Podés iniciar sesión o recuperar tu clave.',
            ]);
        }

        // El unique de cod_client resuelve la carrera de dos registros simultáneos.
        $cliente = null;
        for ($intento = 0; $intento < 3 && ! $cliente; $intento++) {
            try {
                $cliente = Cliente::create([
                    'cod_client'         => Cliente::proximoCodigoRetail(),
                    'razon_social'       => mb_strtoupper(trim($this->nombre)),
                    'localidad'          => '',
                    'cuit'               => '',            // consumidor final: sin CUIT al alta
                    'nro_lista'          => 1,
                    'email'              => $email,
                    'password'           => $this->password,   // cast 'hashed'
                    'debe_cambiar_clave' => false,
                    'autorizado_web'     => true,
                    'habilitado'         => true,
                    'es_retail'          => true,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Otro registro ganó ese W##### → recalcular y reintentar.
            }
        }

        if (! $cliente) {
            throw ValidationException::withMessages([
                'email' => 'No pudimos crear tu cuenta. Probá de nuevo.',
            ]);
        }

        Auth::login($cliente);
        session()->regenerate();
        $cliente->forceFill(['ultimo_ingreso_at' => now()])->save();
        \App\Support\Tracking::registrar('registro');

        // Si venía comprando, directo a terminar el pedido.
        if (Carrito::cantidadTotal() > 0) {
            return $this->redirect(route('carrito'), navigate: true);
        }

        return $this->redirectIntended(route('home'));
    }

    public function render()
    {
        return view('livewire.auth.registro');
    }
}

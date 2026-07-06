<?php

namespace App\Livewire;

use App\Models\Arrepentimiento;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// Botón de Arrepentimiento (Res. 424/2020): formulario PÚBLICO (sin login) para
// revocar una compra dentro de los 10 días. Genera constancia numerada en pantalla.
class BotonArrepentimiento extends Component
{
    public string $nombre = '';
    public string $email = '';
    public string $telefono = '';
    public string $pedido_numero = '';
    public string $detalle = '';

    /** Constancia generada (queda en pantalla tras enviar). */
    public ?string $constancia = null;

    protected function rules(): array
    {
        return [
            'nombre'  => 'required|string|min:3|max:120',
            'email'   => 'required|email:filter|max:255',
            'telefono' => 'nullable|string|max:30',
            'pedido_numero' => 'nullable|string|max:30',
            'detalle' => 'required|string|min:10|max:2000',
        ];
    }

    public function enviar(): void
    {
        $this->validate();

        $claveRl = 'arrepentimiento:' . request()->ip();
        if (RateLimiter::tooManyAttempts($claveRl, 3)) {
            throw ValidationException::withMessages(['detalle' => 'Ya registramos tu solicitud. Si necesitás agregar algo, escribinos por WhatsApp.']);
        }
        RateLimiter::hit($claveRl, 3600);

        $reg = null;
        for ($i = 0; $i < 3 && ! $reg; $i++) {
            try {
                $reg = Arrepentimiento::create([
                    'numero'        => Arrepentimiento::proximoNumero(),
                    'nombre'        => trim($this->nombre),
                    'email'         => mb_strtolower(trim($this->email)),
                    'telefono'      => trim($this->telefono) ?: null,
                    'pedido_numero' => trim($this->pedido_numero) ?: null,
                    'detalle'       => trim($this->detalle),
                ]);
            } catch (UniqueConstraintViolationException) {
                // Carrera del número de constancia → reintentar.
            }
        }

        if (! $reg) {
            throw ValidationException::withMessages(['detalle' => 'No pudimos registrar la solicitud. Probá de nuevo.']);
        }

        $this->constancia = $reg->numero;
    }

    public function render()
    {
        return view('livewire.boton-arrepentimiento');
    }
}

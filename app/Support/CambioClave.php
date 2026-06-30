<?php

namespace App\Support;

use App\Models\Cliente;

// Reglas y aplicación del cambio de clave, en UN solo lugar: las usan tanto el
// componente Livewire (camino normal) como el controller de fallback HTML nativo
// (camino sin JS, por si los assets fallan). Así la validación no diverge.
class CambioClave
{
    public const REGLAS = [
        'nueva'   => 'required|string|min:8|max:64',
        'repetir' => 'required|same:nueva',
    ];

    public const MENSAJES = [
        'nueva.required' => 'Ingresá una nueva contraseña.',
        'nueva.min'      => 'La contraseña debe tener al menos 8 caracteres.',
        'repetir.same'   => 'Las contraseñas no coinciden.',
    ];

    /**
     * Aplica la clave nueva al cliente. Devuelve null si quedó bien, o un mensaje
     * de error si la nueva clave es igual al CUIT (la inicial, que hay que reemplazar).
     */
    public static function aplicar(Cliente $cliente, string $nueva): ?string
    {
        if (preg_replace('/\D/', '', $nueva) === $cliente->cuit) {
            return 'Elegí una contraseña distinta a tu CUIT.';
        }

        $cliente->forceFill([
            'password'           => $nueva, // el cast 'hashed' la encripta (bcrypt)
            'debe_cambiar_clave' => false,
        ])->save();

        return null;
    }
}

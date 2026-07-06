<?php

namespace App\Support;

// Métodos y costos de ENVÍO del checkout retail (v1: costo fijo por método,
// configurable en /gestion/contenido → Envíos; zonas por CP quedan para v2).
// Regla de oro B2C: el costo se ve ANTES de pagar, nunca como sorpresa.
class Envios
{
    /** Métodos habilitados (toggles del panel) con su label y costo base. */
    public static function metodos(): array
    {
        $m = [];
        if (Ajustes::bool('envio_retiro_activo', true)) {
            $m['retiro'] = ['label' => 'Retiro en el local', 'costo' => 0];
        }
        if (Ajustes::bool('envio_domicilio_activo', true)) {
            $m['domicilio'] = ['label' => 'Envío a domicilio', 'costo' => self::costoBase('domicilio')];
        }
        if (Ajustes::bool('envio_cadeteria_activo', false)) {
            $m['cadeteria'] = ['label' => 'Cadetería (zona limitada)', 'costo' => self::costoBase('cadeteria')];
        }

        return $m;
    }

    public static function esValido(string $metodo): bool
    {
        return array_key_exists($metodo, self::metodos());
    }

    public static function label(string $metodo): string
    {
        return self::metodos()[$metodo]['label'] ?? ($metodo ?: '—');
    }

    /**
     * Costo FINAL del envío para un subtotal dado (aplica "gratis desde monto"
     * y el envío gratis de cupón). Retiro siempre 0.
     */
    public static function costo(string $metodo, int $subtotal, bool $cuponEnvioGratis = false): int
    {
        if ($metodo === 'retiro' || $metodo === '') {
            return 0;
        }
        if ($cuponEnvioGratis) {
            return 0;
        }
        if (Ajustes::bool('envio_gratis_activo', false)) {
            $desde = (int) preg_replace('/\D/', '', (string) Ajustes::get('envio_gratis_monto', ''));
            if ($desde > 0 && $subtotal >= $desde) {
                return 0;
            }
        }

        return self::costoBase($metodo);
    }

    /** ¿Este método necesita dirección del cliente? */
    public static function requiereDireccion(string $metodo): bool
    {
        return in_array($metodo, ['domicilio', 'cadeteria'], true);
    }

    private static function costoBase(string $metodo): int
    {
        $clave = $metodo === 'cadeteria' ? 'envio_cadeteria_costo' : 'envio_domicilio_costo';

        return (int) preg_replace('/\D/', '', (string) Ajustes::get($clave, ''));
    }
}

<?php

namespace App\Support;

// Métodos y costos de ENVÍO del checkout retail. Configurable en /gestion/contenido
// → Envíos. Regla de oro B2C: el costo (o el "a coordinar") se ve ANTES de pagar,
// nunca como sorpresa. Modelo Via Tecno: retiro en local + domicilio MdP (costo fijo,
// gratis desde un monto) + envío al interior (a coordinar, la encomienda se paga al
// recibir). Zonas automáticas por CP / paquetería integrada quedan para v2.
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
            $m['domicilio'] = ['label' => 'Envío a domicilio (Mar del Plata)', 'costo' => self::costoBase('domicilio')];
        }
        if (Ajustes::bool('envio_interior_activo', false)) {
            // El flete al interior varía por destino: no se cobra online, se coordina.
            $m['interior'] = ['label' => 'Envío al interior del país', 'costo' => 0];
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

    /** ¿El costo de este método se coordina aparte (no se cobra en el checkout)? */
    public static function aCoordinar(string $metodo): bool
    {
        // Domicilio MdP: por ahora el cliente le paga al repartidor (decisión Federico 16/12/2026),
        // así que la web no lo cobra ni lo factura. Se revierte desde el panel.
        return $metodo === 'interior'
            || ($metodo === 'domicilio' && Ajustes::bool('envio_domicilio_a_coordinar', false));
    }

    /**
     * Costo FINAL del envío para un subtotal dado (aplica "gratis desde monto"
     * y el envío gratis de cupón). Retiro y "a coordinar" siempre 0 en el checkout.
     */
    public static function costo(string $metodo, int $subtotal, bool $cuponEnvioGratis = false): int
    {
        if ($metodo === 'retiro' || $metodo === '' || self::aCoordinar($metodo)) {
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

    /** Etiqueta de costo para el checkout: 'Gratis' | '$5.000' | 'A coordinar'. */
    public static function etiquetaCosto(string $metodo, int $subtotal, bool $cuponEnvioGratis = false): string
    {
        if (self::aCoordinar($metodo)) {
            return 'A coordinar';
        }
        $c = self::costo($metodo, $subtotal, $cuponEnvioGratis);

        return $c === 0 ? 'Gratis' : '$' . number_format($c, 0, ',', '.');
    }

    /** Aclaración que se muestra bajo el método en el checkout (o null si no hay). */
    public static function aclaracion(string $metodo): ?string
    {
        if ($metodo === 'domicilio' && self::aCoordinar('domicilio')) {
            return trim((string) Ajustes::get('envio_domicilio_texto', '')) ?: null;
        }
        if ($metodo === 'domicilio' && Ajustes::bool('envio_gratis_activo', false)) {
            $desde = (int) preg_replace('/\D/', '', (string) Ajustes::get('envio_gratis_monto', ''));
            if ($desde > 0) {
                return 'Gratis en compras desde $' . number_format($desde, 0, ',', '.') . '.';
            }
        }
        if ($metodo === 'interior') {
            return trim((string) Ajustes::get('envio_interior_texto', '')) ?: null;
        }

        return null;
    }

    /** ¿Este método necesita dirección del cliente? */
    public static function requiereDireccion(string $metodo): bool
    {
        return in_array($metodo, ['domicilio', 'cadeteria', 'interior'], true);
    }

    private static function costoBase(string $metodo): int
    {
        $clave = $metodo === 'cadeteria' ? 'envio_cadeteria_costo' : 'envio_domicilio_costo';

        return (int) preg_replace('/\D/', '', (string) Ajustes::get($clave, ''));
    }
}

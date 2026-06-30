<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

// Punto unico de verdad del dolar BNA en la app. Lo alimenta el componente
// Livewire CotizacionDolar (cache 'dolar_bna' / 'dolar_bna_ultimo'). El catalogo
// calcula los precios en pesos con ESTE valor, igual que el widget de la barra.
class Dolar
{
    /** Dolar de respaldo si todavia no se consulto ninguna fuente. */
    public const FALLBACK = 1455;

    /** Valor de venta del dolar BNA (en pesos). */
    public static function venta(): int
    {
        foreach (['dolar_bna', 'dolar_bna_ultimo'] as $key) {
            $d = Cache::get($key);
            if (is_array($d) && ! empty($d['venta'])) {
                return (int) $d['venta'];
            }
        }

        return self::FALLBACK;
    }

    /**
     * ¿El valor de venta() viene de una fuente real (cache) y no del FALLBACK?
     * Se usa para NO tomar decisiones sensibles (reajustar precios) con un dólar
     * de respaldo posiblemente desactualizado.
     */
    public static function confiable(): bool
    {
        foreach (['dolar_bna', 'dolar_bna_ultimo'] as $key) {
            $d = Cache::get($key);
            if (is_array($d) && ! empty($d['venta'])) {
                return true;
            }
        }

        return false;
    }
}

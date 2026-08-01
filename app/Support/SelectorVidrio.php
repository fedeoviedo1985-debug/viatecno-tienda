<?php

namespace App\Support;

// Selector de MODELO para el vidrio templado generico (codigo 1). El articulo agrupa
// 50+ modelos al mismo precio; en Tango es un solo codigo, pero en la web el cliente
// elige su modelo (marca -> modelo) y viaja como "variante" en la linea del pedido.
// La lista de modelos es editable desde el panel (Ajuste 'selector_vidrio_modelos'),
// en formato "Marca: modelo, modelo, ...", una marca por linea. La etiqueta final que
// ve el cliente y que le llega a Federico es "Marca modelo" (ej. "iPhone 13").
class SelectorVidrio
{
    /** Opcion cuando el cliente no encuentra su modelo (no se pierde la venta). */
    public const FALLBACK = 'A confirmar con un asesor';

    /** Codigo del producto que usa el selector (config, editable en el panel). */
    public static function codigo(): string
    {
        return trim((string) Ajustes::get('selector_vidrio_codigo', ''));
    }

    /** ¿Este producto muestra el selector de modelo? (activo + es el codigo + hay modelos) */
    public static function activoPara(string $codigo): bool
    {
        return Ajustes::bool('selector_vidrio_activo', false)
            && self::codigo() !== ''
            && $codigo === self::codigo()
            && self::modelos() !== [];
    }

    /**
     * Modelos parseados desde el Ajuste, agrupados por marca (en orden).
     *
     * @return array<string, string[]>  marca => [modelos]
     */
    public static function modelos(): array
    {
        $txt = (string) Ajustes::get('selector_vidrio_modelos', '');
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $txt) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || ! str_contains($linea, ':')) {
                continue;
            }
            [$marca, $resto] = explode(':', $linea, 2);
            $marca = trim($marca);
            $modelos = array_values(array_filter(
                array_map('trim', explode(',', $resto)),
                fn ($m) => $m !== ''
            ));
            if ($marca !== '' && $modelos !== []) {
                $out[$marca] = $modelos;
            }
        }

        return $out;
    }

    /** Etiqueta final (lo que ve el cliente y le llega al pedido): "Marca modelo". */
    public static function etiqueta(string $marca, string $modelo): string
    {
        return trim($marca . ' ' . $modelo);
    }

    /**
     * Valida una variante recibida del front contra la lista permitida (NO confiar en
     * el cliente). Devuelve la etiqueta canonica si es valida, o null si no existe.
     */
    public static function validar(string $variante): ?string
    {
        $variante = trim($variante);
        if ($variante === '') {
            return null;
        }
        if ($variante === self::FALLBACK) {
            return self::FALLBACK;
        }
        foreach (self::modelos() as $marca => $modelos) {
            foreach ($modelos as $modelo) {
                if (self::etiqueta($marca, $modelo) === $variante) {
                    return $variante;
                }
            }
        }

        return null;
    }
}

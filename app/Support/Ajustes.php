<?php

namespace App\Support;

use App\Models\Ajuste;

// Acceso a los ajustes editables. La app LEE por acá (Ajustes::get / ::bool); el
// panel admin ESCRIBE por acá (::set). Memoiza el mapa clave→valor por request
// (una sola consulta por página) y lo invalida al guardar.
class Ajustes
{
    private static ?array $memo = null;

    /** Mapa clave => valor de todos los ajustes (una consulta por request). */
    public static function todos(): array
    {
        return self::$memo ??= Ajuste::pluck('valor', 'clave')->all();
    }

    public static function get(string $clave, ?string $default = null): ?string
    {
        $v = self::todos()[$clave] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    /** Para toggles (módulos/secciones on-off). */
    public static function bool(string $clave, bool $default = false): bool
    {
        $v = self::todos()[$clave] ?? null;
        if ($v === null) {
            return $default;
        }
        return in_array(mb_strtolower((string) $v), ['1', 'true', 'on', 'si', 'sí'], true);
    }

    public static function set(string $clave, ?string $valor): void
    {
        Ajuste::where('clave', $clave)->update(['valor' => $valor]);
        self::$memo = null;
    }

    /** Olvida el memo (tests / tras cambios externos). */
    public static function olvidar(): void
    {
        self::$memo = null;
    }
}

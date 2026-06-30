<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

// Buscador inteligente del catalogo. Resuelve el problema de nomenclatura
// inconsistente de Tango (Samsung = SM = SMG, iPhone = IPH = Apple, etc.) sin
// tocar los datos: tokeniza la consulta, expande sinonimos de marca, y exige
// que TODOS los tokens matcheen (cada uno contra codigo o descripcion).
// Ej: "samsung a06" → (SM|SMG|SAMSUNG|GALAXY) Y (A06).
class Buscador
{
    /**
     * Sinonimos: el cliente escribe en su vocabulario y los datos de Tango usan
     * otro. Cada grupo expande a todas sus variantes (OR). Incluye marcas
     * (Samsung=SM=SMG…) y tipos de producto (funda=case=cover…).
     */
    private const SINONIMOS = [
        // Marcas
        ['samsung', 'sm', 'smg', 'galaxy'],
        ['iphone', 'iph', 'apple'],
        ['motorola', 'moto'],
        ['xiaomi', 'redmi', 'poco'],
        ['huawei'],
        // Tipos de producto (vocabulario del cliente <-> nomenclatura Tango)
        ['funda', 'fundas', 'case', 'cover', 'covers'],
        ['cargador', 'cargadores', 'charger', 'wallbox'],
        ['auricular', 'auriculares', 'manos libres', 'headphone', 'auris', 'earbud'],
        ['vidrio', 'vidrios', 'templado', 'glass', 'hidrogel'],
        ['cable', 'cables'],
        ['soporte', 'soportes', 'holder', 'tripode'],
        ['anillo', 'anillos', 'ring'],
        ['aro', 'aros'],
        ['correa', 'correas', 'strap'],
        ['agenda', 'agendas'],
    ];

    /** Normaliza: minusculas, sin acentos, espacios colapsados. */
    public static function normalizar(string $txt): string
    {
        $txt = mb_strtolower(trim($txt));
        $txt = strtr($txt, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']);
        return preg_replace('/\s+/', ' ', $txt);
    }

    /**
     * Convierte la consulta en grupos de tokens. Cada grupo es una lista de
     * variantes equivalentes (OR interno). Tokens < 2 chars se ignoran.
     * @return array<int, string[]>
     */
    public static function tokenizar(string $texto): array
    {
        $grupos = [];
        foreach (explode(' ', self::normalizar($texto)) as $tok) {
            if (mb_strlen($tok) < 2) {
                continue;
            }
            $grupos[] = self::variantes($tok);
        }
        return $grupos;
    }

    /** Si el token tiene sinonimos, devuelve todo el grupo; si no, el token solo. */
    private static function variantes(string $token): array
    {
        foreach (self::SINONIMOS as $grupo) {
            if (in_array($token, $grupo, true)) {
                return $grupo;
            }
        }
        return [$token];
    }

    /**
     * Aplica la busqueda al query builder (AND entre tokens, OR entre variantes).
     * Cada variante matchea contra descripcion, codigo O rubro (asi "cargador"
     * encuentra productos del rubro CARGADOR aunque la descripcion no lo diga).
     */
    public static function aplicar(Builder $q, string $texto): Builder
    {
        $grupos = self::tokenizar($texto);

        // Texto que no produjo ningún token válido (p.ej. solo símbolos o letras
        // sueltas) NO debe devolver el catálogo entero → no devolver nada.
        if (empty($grupos) && trim($texto) !== '') {
            return $q->whereRaw('1 = 0');
        }

        foreach ($grupos as $variantes) {
            $q->where(function (Builder $sub) use ($variantes) {
                foreach ($variantes as $v) {
                    $like = '%' . $v . '%';
                    $sub->orWhere('descripcion', 'like', $like)
                        ->orWhere('codigo', 'like', $like)
                        ->orWhere('rubro', 'like', $like);
                }
            });
        }
        return $q;
    }
}

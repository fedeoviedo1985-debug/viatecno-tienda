<?php

namespace App\Support;

// Separa el COLOR (y agrupa variantes) a partir de la descripción. En los datos
// cada color es un código distinto ("SILICON CASE IPH 11 NEGRO/BLANCO/ROJO...").
// El color suele ir al final. Quitándolo se obtiene la "base" → clave de grupo,
// para mostrar UNA tarjeta con selector de color (estilo Samsung) en vez de N.
// El MODELO (IPH 11, A06, G13) queda en la base (es identidad, no variante).
class Variante
{
    /** Colores conocidos → color CSS para el swatch. Modificadores (NOCHE…) sin hex propio. */
    public const COLORES = [
        'NEGRO' => '#1f2937', 'BLANCO' => '#f9fafb', 'ROJO' => '#dc2626', 'AZUL' => '#2563eb',
        'CELESTE' => '#38bdf8', 'VERDE' => '#16a34a', 'AMARILLO' => '#facc15', 'NARANJA' => '#f97316',
        'ROSA' => '#f9a8d4', 'ROSADO' => '#f472b6', 'FUCSIA' => '#db2777', 'VIOLETA' => '#7c3aed',
        'LILA' => '#c4b5fd', 'DORADO' => '#d4af37', 'DORADA' => '#d4af37', 'PLATEADO' => '#cbd5e1', 'PLATA' => '#cbd5e1',
        'GRIS' => '#9ca3af', 'TURQUESA' => '#14b8a6', 'BORDO' => '#7f1d1d', 'MARRON' => '#92400e',
        'VERDEAGUA' => '#2dd4bf',   // unificación verde+turquesa en AGENDA ECO 5 (ver Atributos)
        'BEIGE' => '#e7d8b1', 'NUDE' => '#e8c4a0', 'CORAL' => '#fb7185', 'MENTA' => '#6ee7b7',
        'VINO' => '#7f1d1d', 'ORO' => '#d4af37', 'TRANSPARENTE' => '#e5e7eb', 'CRISTAL' => '#e5e7eb',
        'ROSADORADO' => '#e8b4b8', 'ROSADORADA' => '#e8b4b8', 'GRAFITO' => '#374151', 'PURPURA' => '#9333ea', 'CYAN' => '#22d3ee',
        // Formas abreviadas/truncadas frecuentes en los datos (descripciones cortadas).
        'NEG' => '#1f2937', 'BCO' => '#f9fafb', 'BLA' => '#f9fafb', 'ROJ' => '#dc2626',
        'AZU' => '#2563eb', 'VRD' => '#16a34a', 'AMA' => '#facc15', 'NAR' => '#f97316',
        'ROS' => '#f9a8d4', 'FUC' => '#db2777', 'VIO' => '#7c3aed', 'DOR' => '#d4af37',
        'CEL' => '#38bdf8', 'GRI' => '#9ca3af', 'TURQ' => '#14b8a6', 'ROSADORA' => '#e8b4b8',
        // Truncamientos detectados en el catálogo real (2026-06-11, vetados uno por uno
        // contra la data para NO confundir color con modelo, p.ej. "NEO" = J7/Edge Neo, NO neón).
        'VER' => '#16a34a', 'AMARIL' => '#facc15', 'AMARILL' => '#facc15', 'PLAT' => '#cbd5e1',
        'BLANC' => '#f9fafb', 'VIOL' => '#7c3aed', 'NEGR' => '#1f2937', 'AZ' => '#2563eb',
        'NE' => '#1f2937',
        // 2ª tanda (bicolor: correas trenzadas, manos libres, líneas CARBON FIBER/TR CARD).
        'NARAN' => '#f97316', 'AMAR' => '#facc15', 'BL' => '#f9fafb', 'VE' => '#16a34a',
        'VI' => '#7c3aed', 'RO' => '#dc2626',
        // Variantes de género/número presentes en los datos (NO confundir con CORAZON=forma).
        'NEGRA' => '#1f2937', 'BLANCOS' => '#f9fafb',
    ];

    /** Modificadores que acompañan a un color (se consumen como parte del color).
     *  "Azul Eléctrico" (azul estándar) viene como AZUL + E/EL/ELEC/ELECT/ELECTRICO.
     *  Un modificador SUELTO (sin color real antes) NO es color → ver guard en separar()
     *  (así "MOTO E" no se rompe; verificado que no hay "Moto E" pelado en el catálogo). */
    private const MODIFICADORES = [
        'NOCHE', 'CLARO', 'CLA', 'OSCURO', 'CIELO', 'AGUA', 'PASTEL', 'NEON', 'METALIZADO',
        'E', 'EL', 'ELEC', 'ELECT', 'ELECTRICO', 'ELECTRIC', 'ELECTRICA',
    ];

    /**
     * Devuelve ['base' => string, 'color' => ?string].
     * Consume desde el final los tokens que sean color/modificador (incluye "/" como separador).
     */
    public static function separar(string $descripcion): array
    {
        $desc = trim(preg_replace('/\s+/', ' ', $descripcion));
        // Normaliza separadores de color compuesto: "ROSA/DORADO" -> "ROSA DORADO"
        $crudos = preg_split('/[\s\/]+/', str_replace('/', ' / ', $desc));

        $tokens = [];
        foreach ($crudos as $t) {
            if ($t === '' || $t === '/') {
                continue;
            }
            // Bicolor con guion ("BLANCO-VERDE" en manos libres): se parte SOLO si ambos
            // lados son colores conocidos. Así NO se rompen códigos de modelo (SY-T8, TNC-A02).
            if (str_contains($t, '-') && self::esGuionBicolor($t)) {
                foreach (explode('-', $t) as $parte) {
                    $tokens[] = $parte;
                }
                continue;
            }
            $tokens[] = $t;
        }

        $colorTokens = [];
        while (! empty($tokens)) {
            $ult = mb_strtoupper(end($tokens));
            if (isset(self::COLORES[$ult]) || in_array($ult, self::MODIFICADORES, true)) {
                array_unshift($colorTokens, array_pop($tokens));
            } else {
                break;
            }
        }

        // Guard: si lo consumido son SOLO modificadores (sin un color real), no era
        // color → se devuelve a la base. Evita romper modelos tipo "MOTO E" (la "E"
        // suelta es eléctrico solo cuando acompaña a un color, p.ej. "AZUL E").
        $hayColorReal = false;
        foreach ($colorTokens as $ct) {
            if (isset(self::COLORES[mb_strtoupper($ct)])) {
                $hayColorReal = true;
                break;
            }
        }
        if (! $hayColorReal) {
            $tokens = array_merge($tokens, $colorTokens);
            $colorTokens = [];
        }

        $base = trim(implode(' ', $tokens));
        $color = empty($colorTokens) ? null : mb_strtoupper(implode(' ', $colorTokens));

        // Si quitar el color deja la base vacía, no era variante (ej. producto que ES un color).
        if ($base === '') {
            return ['base' => $desc, 'color' => null];
        }

        return ['base' => $base, 'color' => $color];
    }

    /** ¿Es un token "COLOR-COLOR" (ambos lados colores conocidos)? p.ej. BLANCO-VERDE. */
    private static function esGuionBicolor(string $token): bool
    {
        $partes = explode('-', $token);
        if (count($partes) < 2) {
            return false;
        }
        foreach ($partes as $p) {
            if ($p === '' || ! isset(self::COLORES[mb_strtoupper($p)])) {
                return false;
            }
        }
        return true;
    }

    /** Nombres lindos para el cliente (mapea truncados → palabra completa). */
    private const NOMBRES = [
        'NEG' => 'Negro', 'NEGR' => 'Negro', 'NE' => 'Negro', 'NEGRA' => 'Negro',
        'BCO' => 'Blanco', 'BLA' => 'Blanco', 'BLANC' => 'Blanco', 'BL' => 'Blanco', 'BLANCOS' => 'Blanco',
        'ROJ' => 'Rojo', 'RO' => 'Rojo', 'AZU' => 'Azul', 'AZ' => 'Azul',
        'AMA' => 'Amarillo', 'AMAR' => 'Amarillo', 'AMARIL' => 'Amarillo', 'AMARILL' => 'Amarillo',
        'NAR' => 'Naranja', 'NARAN' => 'Naranja', 'ROS' => 'Rosa', 'FUC' => 'Fucsia',
        'VIO' => 'Violeta', 'VIOL' => 'Violeta', 'VI' => 'Violeta', 'VER' => 'Verde', 'VE' => 'Verde', 'VRD' => 'Verde',
        'DOR' => 'Dorado', 'CEL' => 'Celeste', 'GRI' => 'Gris', 'TURQ' => 'Turquesa', 'PLAT' => 'Plateado',
        'VERDEAGUA' => 'Verde Agua',
        'CLA' => 'Claro',
        'E' => 'Eléctrico', 'EL' => 'Eléctrico', 'ELEC' => 'Eléctrico', 'ELECT' => 'Eléctrico',
        'ELECTRICO' => 'Eléctrico', 'ELECTRIC' => 'Eléctrico', 'ELECTRICA' => 'Eléctrico',
    ];

    /**
     * "Rosa Dorado" (rosegold, como el iPhone 6s) es UN solo color, aunque en los datos
     * de Tango aparezca con MUCHAS grafías: "ROS/DOR", "ROSA DORADO", "ROSA DORADA",
     * o pegado/truncado en una sola palabra "ROSADORADO" / "ROSADORA" (y el inglés
     * "ROSE GOLD" / "ROSEGOLD"). Todas se normalizan a "Rosa Dorado" (hex #e8b4b8), para
     * que un mismo modelo no muestre 2-3 swatches "rosa dorado" con nombres distintos.
     * NO confundir con un bicolor real (ROSA/FUCSIA): solo es rosegold si los tokens son
     * únicamente rosa + dorado.
     */
    private static function esRosaDorado(array $tokens): bool
    {
        // Rosegold escrito como UNA sola palabra (pegada o truncada / inglés).
        $compuestos = ['ROSADORADO', 'ROSADORA', 'ROSADORADA', 'ROSEGOLD'];
        if (count($tokens) === 1 && in_array($tokens[0], $compuestos, true)) {
            return true;
        }

        $rosa = ['ROS', 'ROSA', 'ROSADO', 'ROSE'];
        $oro  = ['DOR', 'DORADO', 'DORADA', 'ORO', 'GOLD'];
        $hayRosa = $hayOro = false;
        foreach ($tokens as $t) {
            if (in_array($t, $rosa, true)) {
                $hayRosa = true;
            } elseif (in_array($t, $oro, true)) {
                $hayOro = true;
            } else {
                return false;   // hay otro token de color → no es rosegold puro
            }
        }
        return $hayRosa && $hayOro;
    }

    /** Lista de hex de los colores conocidos presentes en el nombre (en orden, sin repetir). */
    public static function hexes(?string $color): array
    {
        $tokens = array_values(array_filter(preg_split('/\s+/', mb_strtoupper((string) $color)), fn ($t) => $t !== ''));

        // Rosa dorado / rosegold = UN color, no bicolor.
        if (self::esRosaDorado($tokens)) {
            return ['#e8b4b8'];
        }

        $out = [];
        foreach ($tokens as $tok) {
            if (isset(self::COLORES[$tok]) && ! in_array(self::COLORES[$tok], $out, true)) {
                $out[] = self::COLORES[$tok];
            }
        }
        return $out;
    }

    /** Nombre legible del color para mostrar al cliente ("ROS DOR" → "Rosa Dorado"). */
    public static function colorLabel(?string $color): string
    {
        if (! $color) {
            return 'Único';
        }
        $tokens = array_values(array_filter(preg_split('/\s+/', mb_strtoupper($color)), fn ($t) => $t !== ''));
        if (self::esRosaDorado($tokens)) {
            return 'Rosa Dorado';
        }
        $palabras = array_map(fn ($t) => self::NOMBRES[$t] ?? mb_convert_case(mb_strtolower($t), MB_CASE_TITLE), $tokens);
        return implode(' ', $palabras);
    }

    /** Color CSS para el swatch (toma el primer color conocido del nombre). */
    public static function hex(?string $color): string
    {
        $h = self::hexes($color);
        return $h[0] ?? '#9ca3af';
    }

    /**
     * CSS `background` del swatch: sólido si es un color, o el círculo PARTIDO A LA
     * MITAD si el artículo es bicolor (p.ej. correa NEGRO/BLANCO, manos libres BLANCO-VERDE).
     */
    public static function swatchCss(?string $color): string
    {
        $h = self::hexes($color);
        if (count($h) === 0) {
            return '#9ca3af';
        }
        if (count($h) === 1) {
            return $h[0];
        }
        return "linear-gradient(135deg, {$h[0]} 0 50%, {$h[1]} 50% 100%)";
    }
}

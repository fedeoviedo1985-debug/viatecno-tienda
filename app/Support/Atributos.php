<?php

namespace App\Support;

// ÚNICO lugar donde vive el parseo del texto sucio de Tango (descripciones de 30
// caracteres, abreviadas e inconsistentes). Deriva los atributos ESTRUCTURADOS de
// un artículo a partir de rubro + descripción. La web es el maestro: estos campos
// se persisten y el admin los puede corregir (override). El resto de la app LEE
// estos campos, no vuelve a parsear. Cuando el alta de artículos cargue los
// atributos explícitos (Fase E2), esta heurística queda solo para los datos viejos.
class Atributos
{
    /**
     * @return array{categoria:string, subcategoria:string, grupo:string, color:?string, marca:string}
     */
    public static function derivar(string $rubro, string $descripcion, string $codigo = ''): array
    {
        $rubro = trim($rubro);
        $categoria = Categoria::de($rubro);
        $sep = Variante::separar($descripcion);
        $eje = self::eje($rubro);

        return [
            'categoria'    => $categoria,
            'subcategoria' => Categoria::subDe($categoria, $rubro, $descripcion, $codigo),
            'grupo'        => mb_strtoupper($rubro) . '||' . mb_strtoupper($sep['base']),
            'color'        => self::unificarColor($rubro, $sep['color']),
            // La marca solo aplica cuando el eje es el modelo de teléfono; en
            // universales/tablets (eje = tamaño) no hay marca de teléfono.
            'marca'        => $eje === 'modelo' ? Marca::de($sep['base']) : '',
        ];
    }

    /**
     * Unificaciones de color por rubro (decisión de negocio, "web maestro"). Casos:
     *  - "AGENDA ECO 5": VERDE y TURQUESA son el mismo color → "Verde Agua" (VERDEAGUA).
     *  - "BUMPERS": "Rosa" (ROS) y "Rosa Claro" (ROS CLA) son el mismo → "Rosa Claro".
     * Verificado que ningún modelo tiene los dos a la vez. Acá se centralizan futuras
     * unificaciones de color por rubro.
     */
    private static function unificarColor(string $rubro, ?string $color): ?string
    {
        if ($color === null) {
            return null;
        }
        $r = mb_strtoupper(trim($rubro));
        $c = mb_strtoupper(trim($color));

        if ($r === 'AGENDA ECO 5' && in_array($c, ['VERDE', 'VRD', 'VER', 'TURQUESA', 'TURQ'], true)) {
            return 'VERDEAGUA';
        }

        if ($r === 'BUMPERS' && in_array($c, ['ROS', 'ROSA'], true)) {
            return 'ROS CLA';   // "Rosa" → "Rosa Claro"
        }

        return $color;
    }

    /**
     * Eje de variación dentro de la familia (rubro): por qué se diferencian los
     * artículos que el cliente elige. Determina si hay filtro de marca (solo 'modelo').
     *  - 'modelo' → modelo de teléfono (fundas, vidrios…): muestra filtro de marca.
     *  - 'tamano' → universales/tablets: se eligen por tamaño, sin marca de teléfono.
     *  - 'tipo'   → cables/adaptadores: varían por tipo+longitud (ya en la descripción)
     *               y color, NO por teléfono. Sin marca (además MT=metro daría falsos
     *               Motorola → se evita computar marca basura).
     */
    public static function eje(string $rubro): string
    {
        $r = mb_strtoupper($rubro);
        if (str_contains($r, 'CABLE') || str_contains($r, 'CONECTOR') || str_contains($r, 'OTG') || str_contains($r, 'ADAPT')) {
            return 'tipo';
        }
        if (str_contains($r, 'UNIVERSAL') || str_contains($r, 'TABLET')) {
            return 'tamano';
        }
        return 'modelo';
    }
}

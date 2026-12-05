<?php

namespace App\Support;

// Agrupa los ~74 rubros comerciales del GENERADOR en pocas categorias claras
// para el cliente (principio UX: nombres que el cliente conoce, max nivel simple).
// El match es por PATRONES sobre el rubro → categoriza rubros nuevos solos.
// Federico puede reordenar/renombrar acá; es la fuente unica de categorias.
class Categoria
{
    /** Orden importa: gana el primer patron que matchea. Fallback = 'accesorios'.
     *  Los patrones cubren los DOS arboles del Tango de Via Tecno: VIATECNO/RUBRO
     *  (retail: MOUSE, TECLADOS, PENDRIVE…) y MOBOSHOP (fundas/vidrios de celular).
     *  Notas de orden: vidrios ANTES que smartwatch/camaras (los vidrios de camara/reloj
     *  son vidrios); agendas ANTES que fundas (el path MOBOSHOP es FUNDAS/AGENDAS/…);
     *  cargadores ANTES que gaming/computacion (CARGADORES/FUENTES/NOTEBOOKS/PC/CONSOLAS). */
    public const DEFINICIONES = [
        'vidrios'    => ['label' => 'Vidrios y Protección', 'icono' => '🛡️', 'patrones' => ['VIDRIO', 'HIDROGEL', 'PROTECTOR', 'LAMINA', 'TEMPLADO']],
        'smartwatch' => ['label' => 'Smartwatch',           'icono' => '⌚', 'patrones' => ['SMART WATCH', 'SMARTWATCH']],
        'agendas_tablet' => ['label' => 'Agendas Tablet',  'icono' => '📲', 'patrones' => []], // asignada por regla especial (AGENDA + TABLET)
        'agendas'    => ['label' => 'Agendas',              'icono' => '📒', 'patrones' => ['AGENDA']],
        'fundas'     => ['label' => 'Fundas y Covers',     'icono' => '📱', 'patrones' => ['CASE', 'COVER', 'MAGSAFE', 'PANAL', 'ARMOR', 'TPU', 'FUNDA', 'BUMPER', 'BORDE DIAMANTE']],
        'cables'     => ['label' => 'Cables',                'icono' => '🔌', 'patrones' => ['CABLE']],
        'adaptadores' => ['label' => 'Adaptadores',          'icono' => '🔗', 'patrones' => ['CONECTOR', 'OTG', 'ADAPTADOR', 'ADAPT', 'DIVISOR']],
        'cargadores' => ['label' => 'Cargadores',           'icono' => '⚡', 'patrones' => ['CARGADOR', 'WALLBOX', 'POWER BANK']],
        'energia'    => ['label' => 'Baterías y Pilas',     'icono' => '🔋', 'patrones' => ['BATERIA', 'PILA']],
        'audio'      => ['label' => 'Audio',                'icono' => '🎧', 'patrones' => ['AURICULAR', 'MANOS LIBRES', 'MICROFONO', 'AURIS', 'HEADPHONE', 'AURI', 'PARLANTE', 'RADIO', 'GRABADOR']],
        'gaming'     => ['label' => 'Gaming',               'icono' => '🎮', 'patrones' => ['GAMEPAD', 'CONSOLA', 'JOYSTICK', 'GAMER']],
        'redes'      => ['label' => 'Conectividad y Redes', 'icono' => '📶', 'patrones' => ['CONECTIVIDAD', 'ROUTER', 'REPETIDOR', 'SWITCH', 'ANTENA', 'WIFI']],
        'camaras'    => ['label' => 'Cámaras y Foto',       'icono' => '📷', 'patrones' => ['CAMARA', 'GOPRO']],
        'computacion' => ['label' => 'Computación',         'icono' => '💻', 'patrones' => ['MOUSE', 'TECLADO', 'PENDRIVE', 'MEMORIA', 'DISCO', 'NOTEBOOK', 'HUB', 'LECTOR', 'TABLET', 'CALCULADORA', 'CARTUCHO', 'TINTA', 'CONSUMIBLE', 'IMPRESOR', 'PAPEL', 'LAPIZ', 'LAPICES']],
        'soportes'   => ['label' => 'Soportes',             'icono' => '📐', 'patrones' => ['SOPORTE', 'TRIPODE', 'BASES']],
        'accesorios' => ['label' => 'Accesorios',           'icono' => '✨', 'patrones' => []],
    ];

    /**
     * Subcategorias (2º nivel). Mismo motor: patrones, gana el primero, fallback 'otras'.
     * Orden pensado para resolver solapamientos. El TEXTO que se clasifica depende de la
     * categoría (ver SUBCAT_POR_DESCRIPCION): 'fundas' matchea sobre el RUBRO (SILICON
     * CASE…); 'cables'/'adaptadores' sobre la DESCRIPCIÓN (el tipo —TIPO C, MICROUSB,
     * OTG— vive en la descripción, no en el rubro, que es genérico "CABLES DE DATOS").
     */
    public const SUBCATEGORIAS = [
        'fundas' => [
            'silicona'      => ['label' => 'Silicona / Lisas',      'patrones' => ['SILICON', 'LISO', 'TPU']],
            'magsafe'       => ['label' => 'MagSafe',               'patrones' => ['MAGSAFE', 'MAGNA']],
            'reforzadas'    => ['label' => 'Reforzadas / Antishock', 'patrones' => ['ARMOR', 'PANAL', 'CARBON', 'REFORZAD', 'REF CAJA', 'REF COL', 'COV REF', 'COVER REF']],
            'transparentes' => ['label' => 'Transparentes / Espejo', 'patrones' => ['TRANSPAR', 'ESPEJO', 'MICROPER', 'CRYSTAL', 'CRISTAL']],
            'soporte'       => ['label' => 'Con soporte / Extras',   'patrones' => ['SOPORTE', 'SOLAPA', 'CORREA', 'TARJETA', 'CARD']],
            'bumpers'       => ['label' => 'Bumpers',               'patrones' => ['BUMPER']],
        ],
        // Cables por TIPO de conector (el cliente busca "el de Tipo C", "el de iPhone"…).
        // Orden: iPhone primero (un "CABLE IPHONE 15 TIPO C" es de iPhone, no de Tipo C);
        // "Tipo C a Tipo C" antes que "Tipo C" (el primero contiene al segundo).
        'cables' => [
            'iphone'   => ['label' => 'iPhone',          'patrones' => ['IPHONE', 'LIGHTNING']],
            'tipo_c_c' => ['label' => 'Tipo C a Tipo C', 'patrones' => ['TIPO C/TIPO C', 'TIPO C A C', 'TIPO C A TIPO C', 'C/TIPO C']],
            'microusb' => ['label' => 'Micro USB',       'patrones' => ['MICROUSB', 'MICRO USB', 'MICRO M']],
            'tipo_c'   => ['label' => 'Tipo C',          'patrones' => ['TIPO C', 'USB C', 'USB-C', 'TYPE C']],
        ],
        // Adaptadores por tipo. 'audio' antes que 'adapt' (un "ADAPT AUD" es de audio).
        'adaptadores' => [
            'otg'   => ['label' => 'OTG',            'patrones' => ['OTG']],
            'audio' => ['label' => 'De audio',       'patrones' => ['AUD', '3.5', 'DIVISOR', 'JACK']],
            'adapt' => ['label' => 'Micro / Tipo C', 'patrones' => ['ADAPT', 'ADAP']],
        ],
    ];

    /** Categorias cuyo 2º nivel se decide por la DESCRIPCIÓN del artículo (no por el rubro). */
    public const SUBCAT_POR_DESCRIPCION = ['cables', 'adaptadores'];

    /**
     * Override manual de subcategoria por CÓDIGO, para artículos cuya descripción de
     * Tango no permite inferir el tipo (web maestro sobre datos sucios). Gana sobre los
     * patrones. A futuro lo reemplaza la edición de atributos desde el admin.
     */
    public const OVERRIDE_SUBCATEGORIA = [
        'CD78' => 'microusb',   // "CABLE TELA CAMUFLADO AZUL": es MicroUSB (Lucas 2026-06-29)
    ];

    /**
     * Categorías en modo "pedido rápido por modelo": el catálogo muestra UNA tarjeta
     * por familia (rubro) que abre la pantalla de pedido masivo. Arranca con vidrios;
     * se va extendiendo. (A futuro, editable desde el admin → "todo editable".)
     */
    public const PEDIDO_RAPIDO = ['vidrios', 'agendas', 'agendas_tablet', 'fundas'];

    public static function esPedidoRapido(string $categoria): bool
    {
        return in_array($categoria, self::PEDIDO_RAPIDO, true);
    }

    /** Clave de subcategoria para (categoria, rubro, descripcion, codigo). '' si la categoria no se subdivide. */
    public static function subDe(string $categoria, string $rubro, string $descripcion = '', string $codigo = ''): string
    {
        $subs = self::SUBCATEGORIAS[$categoria] ?? null;
        if (! $subs) {
            return '';
        }
        // Override manual por código (datos cuya descripción no dice el tipo) → gana.
        $cod = mb_strtoupper(trim($codigo));
        if ($cod !== '' && isset(self::OVERRIDE_SUBCATEGORIA[$cod])) {
            return self::OVERRIDE_SUBCATEGORIA[$cod];
        }
        // Fundas clasifica por el rubro; cables/adaptadores por la descripción (ahí vive el tipo).
        $texto = in_array($categoria, self::SUBCAT_POR_DESCRIPCION, true)
            ? mb_strtoupper(trim($descripcion))
            : mb_strtoupper(trim($rubro));
        foreach ($subs as $clave => $def) {
            foreach ($def['patrones'] as $p) {
                if (str_contains($texto, $p)) {
                    return $clave;
                }
            }
        }
        return 'otras';
    }

    /** Subcategorias [clave => label] de una categoria (vacío si no se subdivide). */
    public static function subcategorias(string $categoria): array
    {
        $out = [];
        foreach (self::SUBCATEGORIAS[$categoria] ?? [] as $clave => $def) {
            $out[$clave] = $def['label'];
        }
        if ($out) {
            $out['otras'] = 'Otras';
        }
        return $out;
    }

    public static function subLabel(string $categoria, string $clave): string
    {
        return self::SUBCATEGORIAS[$categoria][$clave]['label'] ?? ($clave === 'otras' ? 'Otras' : ucfirst($clave));
    }

    /**
     * Rubros de Tango que se clasifican por nombre EXACTO, antes que los patrones.
     * "TABLETS" y "TABLETS/VARIOS" solo tienen fundas y siliconas para tablet (verificado
     * 05/12/2026), pero el patrón TABLET los mandaba a computación. Las tablets reales
     * están en "TABLET" (singular) y en subrubros de marca (TABLETS/SAMSUNG…), que siguen
     * yendo a computación.
     */
    public const RUBROS_EXACTOS = [
        'TABLETS'        => 'fundas',
        'TABLETS/VARIOS' => 'fundas',
    ];

    /** Devuelve la clave de categoria para un rubro dado. */
    public static function de(string $rubro): string
    {
        $r = mb_strtoupper(trim($rubro));

        if (isset(self::RUBROS_EXACTOS[$r])) {
            return self::RUBROS_EXACTOS[$r];
        }

        // Agendas de TABLET = categoría propia (una agenda de teléfono no es lo mismo
        // que una de tablet). Regla especial: requiere AMBOS términos.
        if (str_contains($r, 'AGENDA') && str_contains($r, 'TABLET')) {
            return 'agendas_tablet';
        }

        foreach (self::DEFINICIONES as $clave => $def) {
            foreach ($def['patrones'] as $p) {
                if (str_contains($r, $p)) {
                    return $clave;
                }
            }
        }
        return 'accesorios';
    }

    public static function label(string $clave): string
    {
        return self::DEFINICIONES[$clave]['label'] ?? ucfirst($clave);
    }

    public static function icono(string $clave): string
    {
        return self::DEFINICIONES[$clave]['icono'] ?? '•';
    }

    public static function claves(): array
    {
        return array_keys(self::DEFINICIONES);
    }
}

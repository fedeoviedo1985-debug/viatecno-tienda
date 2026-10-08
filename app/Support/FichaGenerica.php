<?php

namespace App\Support;

// Genera fichas técnicas para los accesorios genéricos (vidrios, fundas, TPU, agendas)
// A PARTIR DEL PROPIO NOMBRE DEL ARTÍCULO. No investiga en la web y no inventa datos:
// sólo dice lo que es definicional de la familia y lo que ya está escrito en la descripción.
//
// Regla de oro: si un dato varía entre proveedores (espesor, dureza, capas, mAh), NO va.
// Si no se puede clasificar la familia con certeza, devuelve null y el producto queda sin ficha.
class FichaGenerica
{
    /** Prefijos de marca que aparecen abreviados en las descripciones de Tango. */
    private const MARCAS = [
        'SAMSUNG' => 'Samsung', 'SAMS' => 'Samsung', 'SAM' => 'Samsung', 'SA' => 'Samsung',
        'MOTOROLA' => 'Motorola', 'MOTO' => 'Motorola', 'MOT' => 'Motorola', 'MO' => 'Motorola', 'MT' => 'Motorola',
        'IPHONE' => 'iPhone', 'IPH' => 'iPhone', 'IP' => 'iPhone',
        'IPAD' => 'iPad',
        'XIAOMI' => 'Xiaomi', 'XIA' => 'Xiaomi', 'XIAO' => 'Xiaomi', 'XI' => 'Xiaomi',
        'HUAWEI' => 'Huawei', 'HUA' => 'Huawei', 'HW' => 'Huawei',
        'REDMI' => 'Redmi', 'RED' => 'Redmi', 'POCO' => 'Poco',
        'NOKIA' => 'Nokia', 'NOK' => 'Nokia',
        'ALCATEL' => 'Alcatel', 'ALC' => 'Alcatel',
        'LG' => 'LG', 'TCL' => 'TCL', 'ZTE' => 'ZTE', 'INFINIX' => 'Infinix',
        'REALME' => 'Realme', 'HONOR' => 'Honor', 'OPPO' => 'Oppo', 'VIVO' => 'Vivo',
    ];

    /**
     * Palabras que SÍ pueden formar parte del nombre de un modelo. Cualquier token que no
     * esté acá y no tenga un dígito corta el modelo: así no se cuelan los nombres de diseño
     * ni de color que vienen pegados en la descripción (PALM, FLOR, STONE, FLAMINGO, ANIMAL).
     */
    private const CALIFICADORES = [
        'PRO', 'PROMAX', 'MAX', 'PLUS', 'MINI', 'ULTRA', 'LITE', 'FE', 'NOTE', 'NT',
        'EDGE', 'POWER', 'POWE', 'POW', 'PLAY', 'PRIME', 'CORE', 'NEO', 'SE', 'GO',
        'ONE', 'ACTION', 'FUSION', 'HYPER', 'MACRO', 'ZOOM', 'STYLUS', 'TAB', 'MI',
        'BAND', 'WATCH', 'REDMI', 'POCO', '5G', '4G', 'XR', 'XS', '/', '+',
        'AIR', 'EDG',
        'A', 'C', 'E', 'G', 'J', 'K', 'M', 'S', 'T', 'U', 'X', 'Y', 'Z',
    ];

    /** Abreviaturas del maestro que se escriben completas en la ficha. */
    private const EXPANDIR = [
        'NT' => 'Note', 'POWE' => 'Power', 'POW' => 'Power', 'PROMAX' => 'Pro Max',
        'EDG' => 'Edge',
    ];

    /** Sufijos de modelo que Tango a veces pega al numero: 16PLUS, M7PRO, S23FE. */
    private const SUFIJOS_PEGADOS = 'PROMAX|PLUS|PRO|MAX|ULTRA|FE|AIR';

    /** Colores que Tango pone al final de la descripción. */
    private const COLORES = [
        'NEGRO' => 'negro', 'BLANCO' => 'blanco', 'AZUL' => 'azul', 'ROJO' => 'rojo',
        'VERDE' => 'verde', 'AMARILLO' => 'amarillo', 'ROSA' => 'rosa', 'FUCSIA' => 'fucsia',
        'VIOLETA' => 'violeta', 'LILA' => 'lila', 'CELESTE' => 'celeste', 'GRIS' => 'gris',
        'NARANJA' => 'naranja', 'MARRON' => 'marrón', 'BEIGE' => 'beige', 'DORADO' => 'dorado',
        'PLATEADO' => 'plateado', 'TRANSPARENTE' => 'transparente', 'AQUA' => 'aqua',
        'TURQUESA' => 'turquesa', 'BORDO' => 'bordó', 'CORAL' => 'coral', 'MENTA' => 'menta',
        'LAVANDA' => 'lavanda', 'SURTIDO' => 'surtidos', 'SURTIDOS' => 'surtidos',
    ];

    /**
     * @return array{titulo: string, specs: string, familia: string}|null
     */
    public static function para(?string $descripcion, ?string $grupo): ?array
    {
        $desc = self::normalizar((string) $descripcion);
        $gru  = self::normalizar((string) $grupo);
        if ($desc === '') {
            return null;
        }

        $familia = self::familia($desc, $gru);
        if ($familia === null) {
            return null;
        }

        $color   = self::color($desc);
        $modelo  = self::modelo($desc);
        $bullets = self::bullets($familia, $modelo, $color, $desc);

        if (count($bullets) < 4) {
            return null;   // ficha demasiado flaca: mejor sin ficha que con relleno
        }

        return [
            'titulo'  => self::titulo($familia, $modelo, $color),
            'specs'   => implode("\n", array_map(fn ($b) => '• ' . $b, $bullets)),
            'familia' => $familia['clave'],
        ];
    }

    // ---------------------------------------------------------------- familias

    /** Clasifica el artículo. El orden importa: lo más específico primero. */
    private static function familia(string $desc, string $gru): ?array
    {
        $t = $desc . ' ' . $gru;

        $defs = [
            ['agenda', 'Funda tipo agenda',
                fn () => str_contains($t, 'AGENDA') || str_contains($t, 'BILLETERA') || str_contains($t, 'FLIP COVER')],
            ['vidrio', 'Protector de pantalla de vidrio templado',
                fn () => str_contains($t, 'VIDRIO') || str_contains($t, 'TEMPLADO')],
            ['hidrogel', 'Film protector de hidrogel',
                fn () => str_contains($t, 'HIDROGEL')],
            ['tpu_carbon', 'Funda de TPU texturada',
                fn () => str_contains($t, 'CARBON')],
            ['tpu_transparente', 'Funda de TPU transparente',
                fn () => str_contains($t, 'TPU') && (str_contains($t, 'TRANSPARENTE') || str_contains($t, 'RIGIDO') || str_contains($t, 'CRISTAL'))],
            ['borde_cromado', 'Funda con borde metalizado',
                fn () => str_contains($t, 'CROMAD') || str_contains($t, 'BORDE ANILLO')],
            ['case_reforzado', 'Funda reforzada antigolpes',
                fn () => str_contains($t, 'REFORZAD') || str_contains($t, 'ANTIGOLPE') || str_contains($t, 'ANTISHOCK') || str_contains($t, 'RUGGED')],
            ['silicona', 'Funda de silicona',
                fn () => str_contains($t, 'SILICON') || str_contains($t, 'SILKY')],
            ['case_diseno', 'Funda con diseño estampado',
                fn () => str_contains($t, 'DISENO')],
            ['case', 'Funda protectora',
                fn () => str_contains($t, 'CASE') || str_contains($t, 'FUNDA') || str_contains($t, 'COVER') || str_contains($t, 'TPU')],
        ];

        foreach ($defs as [$clave, $nombre, $test]) {
            if ($test()) {
                return ['clave' => $clave, 'nombre' => $nombre];
            }
        }

        return null;
    }

    // ----------------------------------------------------------------- bullets

    private static function bullets(array $fam, ?string $modelo, ?string $color, string $desc): array
    {
        $b = ['Tipo de producto: ' . lcfirst($fam['nombre'])];

        if ($modelo !== null) {
            $b[] = 'Compatibilidad: ' . $modelo;
        }

        switch ($fam['clave']) {
            case 'vidrio':
                $b[] = 'Material: vidrio templado';
                $b[] = self::coberturaTotal($desc)
                    ? 'Cobertura: pantalla completa, con marco de color en los bordes'
                    : 'Cobertura: superficie plana de la pantalla';
                if (str_contains($desc, 'PRIVACIDAD')) {
                    $b[] = 'Filtro de privacidad: reduce el ángulo de visión lateral';
                }
                if (str_contains($desc, 'MATE')) {
                    $b[] = 'Terminación: mate, antirreflejo';
                }
                if (str_contains($desc, 'CAMARA')) {
                    $b[] = 'Aplicación: protege el módulo de cámara, no la pantalla';
                }
                $b[] = 'Colocación: adhesivo de silicona, se puede quitar sin dejar residuo';
                $b[] = 'Función: absorbe golpes y evita rayaduras en la pantalla original';
                break;

            case 'hidrogel':
                $b[] = 'Material: film de hidrogel flexible';
                $b[] = 'Cobertura: pantalla completa, incluidos los bordes curvos';
                $b[] = 'Ventaja frente al vidrio: se adapta a pantallas curvas y no se levanta en los bordes';
                $b[] = 'Colocación: adhesivo, se recupera solo ante marcas superficiales';
                break;

            case 'agenda':
                $b[] = 'Formato: tapa abatible tipo libro que cubre la pantalla';
                if (! self::esTablet($desc) && ! str_contains($desc, 'SMART CASE')) {
                    $b[] = 'Interior: ranuras para tarjetas y bolsillo';
                }
                $b[] = 'Uso adicional: la tapa plegada funciona como soporte';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;

            case 'silicona':
                $b[] = 'Material: silicona flexible';
                if (str_contains($desc, 'SILKY')) {
                    $b[] = 'Terminación: superficie mate, suave al tacto';
                }
                if (str_contains($desc, 'REPLICA')) {
                    $b[] = 'Estilo: réplica de la funda oficial del modelo (no es producto original)';
                }
                $b[] = 'Protección: cubre la parte trasera y los cuatro laterales';
                $b[] = 'Bordes elevados en pantalla y cámara para que no apoyen sobre la mesa';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;

            case 'tpu_transparente':
                $b[] = 'Material: TPU transparente';
                $b[] = 'Ventaja: deja a la vista el color y el diseño original del equipo';
                $b[] = 'Protección: cubre la parte trasera y los cuatro laterales';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;

            case 'tpu_carbon':
                $b[] = 'Material: TPU flexible';
                $b[] = 'Terminación: texturada tipo fibra de carbono, antideslizante';
                $b[] = 'Protección: cubre la parte trasera y los cuatro laterales';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;

            case 'borde_cromado':
                $b[] = 'Material: TPU flexible';
                $b[] = 'Terminación: borde metalizado y botones cromados';
                $b[] = 'Protección: cubre la parte trasera y los cuatro laterales';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;

            case 'case_reforzado':
                $b[] = 'Construcción: reforzada, pensada para amortiguar caídas';
                $b[] = 'Protección: esquinas y bordes reforzados';
                $b[] = 'Bordes elevados en pantalla y cámara para que no apoyen sobre la mesa';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;

            case 'case_diseno':
                $b[] = 'Terminación: con diseño estampado';
                $b[] = 'Protección: cubre la parte trasera y los cuatro laterales';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;

            default:
                $b[] = 'Protección: cubre la parte trasera y los cuatro laterales';
                $b[] = 'Accesos: calados para cámara, botones y conectores';
                break;
        }

        if ($color !== null) {
            $b[] = 'Color: ' . $color;
        }

        return $b;
    }

    /** Los "D" (3D/5D/6D/9D/111D) y el full glue son nombres comerciales del vidrio full cover. */
    private static function coberturaTotal(string $desc): bool
    {
        return (bool) preg_match('/\b\d+D\b/', $desc)
            || str_contains($desc, 'FULL')
            || str_contains($desc, 'CURVO');
    }

    // ------------------------------------------------------------------ título

    private static function titulo(array $fam, ?string $modelo, ?string $color): string
    {
        $t = $fam['nombre'];
        if ($modelo !== null) {
            $t .= ' para ' . $modelo;
        }
        if ($color !== null && $color !== 'surtidos') {
            $t .= ' — ' . $color;
        }

        return $t;
    }

    // ------------------------------------------------------------------ piezas

    /**
     * El modelo se ancla en la marca: se busca el primer token que sea una marca conocida y
     * se toma lo que sigue mientras sean tokens con dígito o calificadores de modelo.
     * Sin marca reconocida devuelve null — preferimos una ficha sin compatibilidad antes
     * que una compatibilidad inventada.
     */
    private static function modelo(string $desc): ?string
    {
        $tokens = preg_split('/\s+/', str_replace('/', ' / ', $desc), -1, PREG_SPLIT_NO_EMPTY);

        // Marca pegada al modelo: IPH11PMAX, I16PROMAX, SAMA32.
        foreach ($tokens as $i => $tk) {
            if (preg_match('/^(IPH|IP|I)(\d{1,2}.*)$/', trim($tk, '.,-'), $m) && preg_match('/^\d/', $m[2])) {
                $tokens[$i] = "IPH";   // I16PLUS: la I sola no es marca, se normaliza
                array_splice($tokens, $i + 1, 0, [$m[2]]);
                break;
            }
        }

        // Sufijo pegado al numero: 16PLUS -> 16 PLUS, M7PRO -> M7 PRO, S23FE -> S23 FE.
        $sep = [];
        foreach ($tokens as $tk) {
            if (preg_match('/^([A-Z]?\d+)(' . self::SUFIJOS_PEGADOS . ')$/', trim($tk, '.,-'), $m)) {
                $sep[] = $m[1];
                $sep[] = $m[2];
            } else {
                $sep[] = $tk;
            }
        }
        $tokens = $sep;

        $inicio = null;
        $marca  = null;
        foreach ($tokens as $i => $tk) {
            $limpio = trim($tk, '.,-');
            if (isset(self::MARCAS[$limpio])) {
                $marca  = self::MARCAS[$limpio];
                $inicio = $i + 1;
                break;
            }
        }

        // Sin marca escrita, S20..S29 es la linea Galaxy S de Samsung (VIDRIO 9D S25 PLUS).
        if ($inicio === null) {
            foreach ($tokens as $i => $tk) {
                if (preg_match('/^S2\d$/', trim($tk, '.,-'))) {
                    $marca  = 'Samsung';
                    $inicio = $i;
                    break;
                }
            }
        }
        if ($inicio === null) {
            return null;
        }

        // IP/I en un articulo de tablet es iPad, no iPhone: sin certeza, sin compatibilidad.
        if ($marca === 'iPhone' && self::esTablet($desc)) {
            return null;
        }

        // La marca a veces viene dos veces seguidas: IPHONE IPH 6 PLUS, XIAOMI XIA N 10.
        while ($inicio < count($tokens) && isset(self::MARCAS[trim($tokens[$inicio], '.,-')])) {
            $inicio++;
        }

        $calif = array_flip(self::CALIFICADORES);
        $partes = [];
        for ($i = $inicio; $i < count($tokens) && count($partes) < 6; $i++) {
            $tk = trim($tokens[$i], '.,-');
            if ($tk === '') {
                continue;
            }
            if (isset(self::COLORES[$tk])) {
                break;                       // el color cierra el nombre del modelo
            }
            if (! preg_match('/\d/', $tk) && ! isset($calif[$tk])) {
                break;                       // palabra de diseño o relleno: acá termina
            }
            $partes[] = self::EXPANDIR[$tk] ?? self::capitalizar($tk);
        }

        if (! $partes) {
            return null;                     // la marca sola no sirve como compatibilidad
        }

        $modelo = preg_replace('/\s+\/\s+/', ' / ', implode(' ', $partes));

        return trim($marca . ' ' . $modelo);
    }

    private static function esTablet(string $desc): bool
    {
        return str_contains($desc, 'TABLET') || str_contains($desc, 'IPAD');
    }

    /** ONE -> One, PLUS -> Plus; A32, S20, 5G y siglas de 2 letras quedan como están. */
    private static function capitalizar(string $tk): string
    {
        if (preg_match('/^[A-Z]{3,}$/', $tk)) {
            return ucfirst(strtolower($tk));
        }

        return $tk;
    }

    private static function color(string $desc): ?string
    {
        $tokens = preg_split('/[\s\/]+/', $desc, -1, PREG_SPLIT_NO_EMPTY);
        for ($i = count($tokens) - 1; $i >= 0; $i--) {
            $tk = trim($tokens[$i], '.,-');
            if (isset(self::COLORES[$tk])) {
                return self::COLORES[$tk];
            }
        }

        return null;
    }

    /** Mayúsculas sin acentos, para poder comparar contra literales. */
    private static function normalizar(string $s): string
    {
        $s = mb_strtoupper(trim($s), 'UTF-8');
        $s = strtr($s, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N']);
        $s = str_replace('||', ' ', $s);   // el grupo viene como "RUTA/RUTA||NOMBRE"

        return preg_replace('/\s+/', ' ', $s);
    }
}

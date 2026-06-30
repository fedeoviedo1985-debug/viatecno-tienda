<?php

namespace App\Support;

// Detecta la MARCA de teléfono a partir de la descripción de Tango (nomenclatura
// sucia: IPH, SM, SMG, MT…). Sirve para el filtro por marca del pedido rápido.
// Mismo criterio que el buscador; necesita curado igual que los colores.
class Marca
{
    /** clave => [abreviaturas en los datos] (en MAYÚSCULAS). */
    public const MARCAS = [
        'iphone'   => ['IPH', 'IPHONE', 'APPLE'],
        'samsung'  => ['SM', 'SMG', 'SAMSUNG', 'GALAXY'],
        'motorola' => ['MT', 'MOTO', 'MOTOROLA'],
        // 'NOTE' = línea Redmi Note (Xiaomi). Seguro en este catálogo: no hay Samsung
        // Galaxy Note cargado. Si algún día entra un Samsung Note, hay que pasar a la
        // marca explícita por artículo (web-maestro), no al texto.
        'xiaomi'   => ['XM', 'XIAOMI', 'REDMI', 'POCO', 'NOTE'],
        'lg'       => ['LG'],
        'nokia'    => ['NOKIA'],
        'huawei'   => ['HUAWEI'],
    ];

    public const LABELS = [
        'iphone' => 'iPhone', 'samsung' => 'Samsung', 'motorola' => 'Motorola',
        'xiaomi' => 'Xiaomi', 'lg' => 'LG', 'nokia' => 'Nokia', 'huawei' => 'Huawei',
        'otras' => 'Otras',
    ];

    /**
     * Patrones de CÓDIGO DE MODELO → marca, para cuando la marca NO está escrita en
     * la descripción (la sabían "de cabeza" los vendedores y clientes). Solo patrones
     * verificados como inequívocos EN ESTE CATÁLOGO contra los datos.
     * Samsung Galaxy A (A04, A06, A14, A55, A20S…) y S (S22, S23, S24, S25, S23FE…):
     * verificado que ningún iPhone/Motorola/Xiaomi usa A##/S## acá (0 conflictos en
     * 780 artículos). Redmi A es de un solo dígito (A1/A2/A3) → no matchea \d{2}.
     */
    public const PATRONES = [
        'samsung' => ['/^A\d{2}[A-Z]?$/', '/^S\d{2}/'],
    ];

    /** Clave de marca para una descripción/modelo, o 'otras' si no se reconoce. */
    public static function de(string $texto): string
    {
        $tokens = preg_split('/[\s\/\-]+/', mb_strtoupper($texto));

        // 1) Marca escrita explícitamente (abreviada o completa). Tiene prioridad.
        foreach (self::MARCAS as $clave => $abrevs) {
            foreach ($tokens as $t) {
                if (in_array($t, $abrevs, true)) {
                    return $clave;
                }
            }
        }

        // 2) Marca deducida del código de modelo (no estaba escrita).
        foreach (self::PATRONES as $clave => $patrones) {
            foreach ($tokens as $t) {
                foreach ($patrones as $re) {
                    if (preg_match($re, $t)) {
                        return $clave;
                    }
                }
            }
        }

        return 'otras';
    }

    public static function label(string $clave): string
    {
        return self::LABELS[$clave] ?? ucfirst($clave);
    }
}

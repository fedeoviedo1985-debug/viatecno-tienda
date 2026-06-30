<?php

namespace App\Support;

// Convierte la descripción interna abreviada ("ECO 5 MT E14") en un nombre
// legible para el cliente ("Agenda Eco 5 Motorola E14"): expande abreviaturas,
// corrige mayúsculas y antepone el tipo de producto si hace falta.
// Heurística para los datos viejos; a futuro habrá un campo editable en el admin.
class NombreComercial
{
    /** Token EN MAYÚSCULA → forma legible (marcas y términos del rubro). */
    private const EXPANSIONES = [
        // Marcas (abreviadas y completas)
        'MT' => 'Motorola', 'MOT' => 'Motorola', 'MOTO' => 'Motorola', 'MOTOROLA' => 'Motorola',
        'SM' => 'Samsung', 'SMG' => 'Samsung', 'SAMS' => 'Samsung', 'SAMSUNG' => 'Samsung',
        'IPH' => 'iPhone', 'IPHONE' => 'iPhone', 'APPLE' => 'Apple',
        'XM' => 'Xiaomi', 'XIAO' => 'Xiaomi', 'XIAOMI' => 'Xiaomi', 'REDMI' => 'Redmi', 'POCO' => 'Poco',
        'HW' => 'Huawei', 'HUAWEI' => 'Huawei', 'NOK' => 'Nokia',
        'TPU' => 'TPU', 'HD' => 'HD', 'OTG' => 'OTG', 'USB' => 'USB', 'LED' => 'LED',
        'RGB' => 'RGB', 'MM' => 'mm', '4G' => '4G', '5G' => '5G',
        // Términos de producto
        'AG' => 'Agenda', 'TAB' => 'Tablet', 'GIRA' => 'Giratoria',
        'COV' => 'Cover', 'REF' => 'Reforzado', 'COL' => 'Color', 'CAJ' => 'Caja',
        'SOP' => 'Soporte', 'CARG' => 'Cargador', 'VID' => 'Vidrio', 'MOD' => 'Modelo',
        'INAL' => 'Inalámbrico', 'UNIV' => 'Universal', 'TRANSP' => 'Transparente',
        'SILICON' => 'Silicona', 'MAGSAFE' => 'MagSafe', 'PREM' => 'Premium',
    ];

    /** Prefijo (singular) a anteponer por categoría si el nombre no dice ya el tipo. */
    private const PREFIJO_CATEGORIA = [
        'fundas' => 'Funda', 'vidrios' => 'Vidrio', 'agendas' => 'Agenda',
        'cables' => 'Cable', 'adaptadores' => 'Adaptador', 'cargadores' => 'Cargador', 'soportes' => 'Soporte',
    ];

    /** Palabras que ya indican el tipo de producto (entonces no se antepone prefijo). */
    private const TIPOS = [
        'funda', 'case', 'cover', 'magsafe', 'vidrio', 'templado', 'hidrogel', 'cable',
        'cargador', 'auricular', 'microfono', 'soporte', 'tripode', 'agenda', 'anillo',
        'aro', 'correa', 'bumper', 'protector', 'adaptador', 'conector', 'estuche', 'funda',
    ];

    public static function de(string $categoria, string $base): string
    {
        $nombre = self::titular($base, $categoria);

        $sinTipo = collect(self::TIPOS)->every(fn ($t) => ! str_contains(mb_strtolower($nombre), $t));
        if ($sinTipo && isset(self::PREFIJO_CATEGORIA[$categoria])) {
            $nombre = self::PREFIJO_CATEGORIA[$categoria] . ' ' . $nombre;
        }

        return trim($nombre);
    }

    /** Expande y corrige mayúsculas token por token. */
    private static function titular(string $texto, string $categoria = ''): string
    {
        $tokens = preg_split('/\s+/', trim($texto));
        $out = [];
        foreach ($tokens as $tok) {
            if ($tok === '') {
                continue;
            }
            $upper = mb_strtoupper($tok);
            // En cables, "MT" = metro (longitud), NO Motorola. La marca está
            // sobrecargada con la unidad → no expandirla en esta categoría.
            if ($upper === 'MT' && $categoria === 'cables') {
                $out[] = 'MT';
                continue;
            }
            if (isset(self::EXPANSIONES[$upper])) {
                $out[] = self::EXPANSIONES[$upper];
            } elseif (preg_match('/^[A-Za-zÁÉÍÓÚÑáéíóúñ]+$/u', $tok) && mb_strlen($tok) >= 3) {
                // Palabra alfabética → Capitalizada (MALLADO → Mallado)
                $out[] = mb_convert_case(mb_strtolower($tok), MB_CASE_TITLE, 'UTF-8');
            } else {
                // Código de modelo (E14, A06, 9D, S23, 2M) → tal cual en mayúscula
                $out[] = $upper;
            }
        }
        return implode(' ', $out);
    }
}

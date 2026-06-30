<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

// Recolor por software (sin IA): toma una foto base y la "pinta" hacia otro color,
// rotando el TONO de los píxeles con color (saturados) y dejando intacto el fondo
// blanco, los grises y las sombras. No inventa ni deforma nada: misma foto, otro
// color. Ideal para productos de color uniforme (agendas, fundas lisas, cases).
// Los colores neutros (negro/blanco/gris/transparente) NO son recoloreables: no
// tienen tono que rotar → se cargan a mano.
class Recolor
{
    private const CALIDAD = 80;
    private const SAT_MIN = 0.18;   // bajo esto, el píxel es fondo/gris → no se toca

    /**
     * ¿El color destino tiene tono suficiente para recolorear hacia él? Los neutros
     * quedan afuera: muy oscuros (→negro), muy claros (→blanco) o poco saturados
     * (gris/plateado/transparente). El negro #1f2937 cae por luminosidad baja.
     */
    public static function esRecolorable(string $hex): bool
    {
        [, $s, $l] = self::hex2hsl($hex);

        return $s >= 0.25 && $l >= 0.22 && $l <= 0.82;
    }

    /**
     * Genera una variante de la foto base (ruta relativa del disco 'public') pintada
     * hacia $hexDestino. Devuelve los bytes WebP, o null si no se pudo leer la base.
     */
    public static function generar(string $baseRelativa, string $hexDestino): ?string
    {
        if (! Storage::disk('public')->exists($baseRelativa)) {
            return null;
        }

        $img = @imagecreatefromstring(Storage::disk('public')->get($baseRelativa));
        if ($img === false) {
            return null;
        }

        [$hDest] = self::hex2hsl($hexDestino);
        $w = imagesx($img);
        $h = imagesy($img);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                $r = ($c >> 16) & 255;
                $g = ($c >> 8) & 255;
                $b = $c & 255;
                [, $s, $l] = self::rgb2hsl($r, $g, $b);
                if ($s < self::SAT_MIN) {
                    continue;   // fondo blanco / gris / sombra → intacto
                }
                [$nr, $ng, $nb] = self::hsl2rgb($hDest, min(1.0, $s * 1.05), $l);
                imagesetpixel($img, $x, $y, ($nr << 16) | ($ng << 8) | $nb);
            }
        }

        ob_start();
        imagewebp($img, null, self::CALIDAD);
        $bytes = ob_get_clean();
        imagedestroy($img);

        return $bytes;
    }

    private static function hex2hsl(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return self::rgb2hsl($r, $g, $b);
    }

    private static function rgb2hsl(int $r, int $g, int $b): array
    {
        $r /= 255; $g /= 255; $b /= 255;
        $max = max($r, $g, $b); $min = min($r, $g, $b);
        $l = ($max + $min) / 2; $d = $max - $min;
        if ($d == 0) {
            return [0.0, 0.0, $l];
        }
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        switch ($max) {
            case $r: $h = (($g - $b) / $d) + ($g < $b ? 6 : 0); break;
            case $g: $h = (($b - $r) / $d) + 2; break;
            default: $h = (($r - $g) / $d) + 4; break;
        }

        return [$h / 6, $s, $l];
    }

    private static function hsl2rgb(float $h, float $s, float $l): array
    {
        if ($s == 0) {
            $v = (int) round($l * 255);

            return [$v, $v, $v];
        }
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;

        return [
            (int) round(self::h2($p, $q, $h + 1 / 3) * 255),
            (int) round(self::h2($p, $q, $h) * 255),
            (int) round(self::h2($p, $q, $h - 1 / 3) * 255),
        ];
    }

    private static function h2(float $p, float $q, float $t): float
    {
        if ($t < 0) { $t += 1; }
        if ($t > 1) { $t -= 1; }
        if ($t < 1 / 6) { return $p + ($q - $p) * 6 * $t; }
        if ($t < 1 / 2) { return $q; }
        if ($t < 2 / 3) { return $p + ($q - $p) * (2 / 3 - $t) * 6; }

        return $p;
    }
}

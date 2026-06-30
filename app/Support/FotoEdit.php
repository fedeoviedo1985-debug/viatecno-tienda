<?php

namespace App\Support;

// Edición de fotos por software (GD puro, sin IA, sin dependencias). Herramientas
// OPCIONALES y combinables, pensadas para fotos de producto sobre fondo claro:
//   - fondo  : 'blanco' (empareja el fondo a blanco puro) | 'transparente' (lo quita)
//   - encuadrar: recorta el producto, lo centra y lo cuadra
//   - realzar : balance de blancos + estiramiento de contraste + nitidez leve
// El "fondo" detecta el área clara CONECTADA al borde (flood-fill), así no toca
// zonas claras DENTRO del producto. Para fondos sucios/no uniformes el resultado
// es pobre (ahí entraría la IA, futuro) → por eso siempre se previsualiza antes.
class FotoEdit
{
    private const LADO = 1600;       // tope de salida (igual que las fotos de producto)
    private const MASK_LADO = 800;   // resolución a la que se detecta el fondo (rápido)
    private const TOL = 46.0;        // distancia de color para considerar "fondo"
    private const CALIDAD = 80;

    /** @param array{fondo?:?string, encuadrar?:bool, realzar?:bool} $ops */
    public static function procesar(string $bytes, array $ops): ?string
    {
        $img = @imagecreatefromstring($bytes);
        if ($img === false) {
            return null;
        }
        $img = self::aLienzo($img);   // truecolor con alpha, ≤ LADO

        $fondo = $ops['fondo'] ?? null;
        $encuadrar = ! empty($ops['encuadrar']);
        $mask = ($fondo !== null || $encuadrar) ? self::mascaraFondo($img) : null;

        if ($fondo === 'blanco' && $mask !== null) {
            self::pintarFondoBlanco($img, $mask);
        } elseif ($fondo === 'transparente' && $mask !== null) {
            self::pintarFondoTransparente($img, $mask);
        }

        if ($encuadrar && $mask !== null) {
            $img = self::encuadrar($img, $mask, $fondo === 'transparente');
        }

        if (! empty($ops['realzar'])) {
            self::realzar($img);
        }

        ob_start();
        imagesavealpha($img, true);
        imagewebp($img, null, self::CALIDAD);
        $out = ob_get_clean();
        imagedestroy($img);

        return $out;
    }

    /** Copia a un lienzo truecolor con alpha, reescalando si supera el tope. */
    private static function aLienzo(\GdImage $src): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $r = min(1.0, self::LADO / max($w, $h));
        $nw = (int) round($w * $r);
        $nh = (int) round($h * $r);

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);

        return $dst;
    }

    /** Máscara de fondo (string de w*h, "\1"=fondo): área clara conectada al borde. */
    private static function mascaraFondo(\GdImage $img): string
    {
        $w = imagesx($img);
        $h = imagesy($img);

        // Detección en baja resolución (rápida), luego se escala la máscara.
        $sw = (int) min($w, self::MASK_LADO);
        $sh = (int) max(1, round($h * $sw / $w));
        $small = imagecreatetruecolor($sw, $sh);
        imagecopyresampled($small, $img, 0, 0, 0, 0, $sw, $sh, $w, $h);

        [$rr, $rg, $rb] = self::refEsquinas($small, $sw, $sh);
        $tol2 = self::TOL * self::TOL;
        $vis = str_repeat("\0", $sw * $sh);
        $stack = [];

        $esFondo = function (int $x, int $y) use ($small, $rr, $rg, $rb, $tol2): bool {
            $c = imagecolorat($small, $x, $y);
            $dr = (($c >> 16) & 255) - $rr;
            $dg = (($c >> 8) & 255) - $rg;
            $db = ($c & 255) - $rb;

            return ($dr * $dr + $dg * $dg + $db * $db) <= $tol2;
        };
        $push = function (int $x, int $y) use (&$vis, &$stack, $sw, $sh, $esFondo): void {
            if ($x < 0 || $y < 0 || $x >= $sw || $y >= $sh) {
                return;
            }
            $i = $y * $sw + $x;
            if ($vis[$i] === "\1" || ! $esFondo($x, $y)) {
                return;
            }
            $vis[$i] = "\1";
            $stack[] = $i;
        };

        for ($x = 0; $x < $sw; $x++) {
            $push($x, 0);
            $push($x, $sh - 1);
        }
        for ($y = 0; $y < $sh; $y++) {
            $push(0, $y);
            $push($sw - 1, $y);
        }
        while ($stack) {
            $i = array_pop($stack);
            $x = $i % $sw;
            $y = intdiv($i, $sw);
            $push($x - 1, $y);
            $push($x + 1, $y);
            $push($x, $y - 1);
            $push($x, $y + 1);
        }
        imagedestroy($small);

        // Escala la máscara chica a tamaño completo (nearest).
        $full = str_repeat("\0", $w * $h);
        for ($y = 0; $y < $h; $y++) {
            $sy = (int) min($sh - 1, $y * $sh / $h);
            $base = $sy * $sw;
            $fb = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                $sx = (int) min($sw - 1, $x * $sw / $w);
                if ($vis[$base + $sx] === "\1") {
                    $full[$fb + $x] = "\1";
                }
            }
        }

        return $full;
    }

    private static function refEsquinas(\GdImage $img, int $w, int $h): array
    {
        $pts = [[1, 1], [$w - 2, 1], [1, $h - 2], [$w - 2, $h - 2]];
        $r = $g = $b = 0;
        foreach ($pts as [$x, $y]) {
            $c = imagecolorat($img, max(0, $x), max(0, $y));
            $r += ($c >> 16) & 255;
            $g += ($c >> 8) & 255;
            $b += $c & 255;
        }

        return [(int) ($r / 4), (int) ($g / 4), (int) ($b / 4)];
    }

    private static function pintarFondoBlanco(\GdImage $img, string $mask): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $white = imagecolorallocate($img, 255, 255, 255);
        for ($y = 0; $y < $h; $y++) {
            $fb = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                if ($mask[$fb + $x] === "\1") {
                    imagesetpixel($img, $x, $y, $white);
                }
            }
        }
    }

    private static function pintarFondoTransparente(\GdImage $img, string $mask): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        imagealphablending($img, false);
        $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
        for ($y = 0; $y < $h; $y++) {
            $fb = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                if ($mask[$fb + $x] === "\1") {
                    imagesetpixel($img, $x, $y, $trans);
                }
            }
        }
    }

    /** Recorta al producto (no-fondo), lo centra y lo cuadra. */
    private static function encuadrar(\GdImage $img, string $mask, bool $transparente): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $minX = $w; $minY = $h; $maxX = -1; $maxY = -1;
        for ($y = 0; $y < $h; $y++) {
            $fb = $y * $w;
            for ($x = 0; $x < $w; $x++) {
                if ($mask[$fb + $x] === "\0") {   // producto
                    if ($x < $minX) { $minX = $x; }
                    if ($x > $maxX) { $maxX = $x; }
                    if ($y < $minY) { $minY = $y; }
                    if ($y > $maxY) { $maxY = $y; }
                }
            }
        }
        if ($maxX < 0) {
            return $img;   // todo "fondo": no se pudo detectar producto
        }

        $cw = $maxX - $minX + 1;
        $ch = $maxY - $minY + 1;
        $margen = (int) round(max($cw, $ch) * 0.06);
        $lado = max($cw, $ch) + $margen * 2;

        $out = imagecreatetruecolor($lado, $lado);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        if ($transparente) {
            imagefilledrectangle($out, 0, 0, $lado, $lado, imagecolorallocatealpha($out, 0, 0, 0, 127));
        } else {
            imagefilledrectangle($out, 0, 0, $lado, $lado, imagecolorallocate($out, 255, 255, 255));
        }
        $dx = (int) (($lado - $cw) / 2);
        $dy = (int) (($lado - $ch) / 2);
        imagecopy($out, $img, $dx, $dy, $minX, $minY, $cw, $ch);
        imagedestroy($img);

        return $out;
    }

    /** Balance de blancos (gray-world) + estiramiento de contraste + nitidez leve. */
    private static function realzar(\GdImage $img): void
    {
        $w = imagesx($img);
        $h = imagesy($img);

        // Promedios por canal (gray-world).
        $sr = $sg = $sb = 0; $n = 0;
        $paso = max(1, (int) (($w * $h) / 40000));   // muestreo para velocidad
        for ($i = 0, $tot = $w * $h; $i < $tot; $i += $paso) {
            $c = imagecolorat($img, $i % $w, intdiv($i, $w));
            $sr += ($c >> 16) & 255; $sg += ($c >> 8) & 255; $sb += $c & 255; $n++;
        }
        $ar = $sr / $n; $ag = $sg / $n; $ab = $sb / $n;
        $gris = ($ar + $ag + $ab) / 3;
        $kr = $ar > 0 ? min(1.3, max(0.77, $gris / $ar)) : 1;
        $kg = $ag > 0 ? min(1.3, max(0.77, $gris / $ag)) : 1;
        $kb = $ab > 0 ? min(1.3, max(0.77, $gris / $ab)) : 1;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                $a = ($c >> 24) & 127;
                $r = (int) min(255, (($c >> 16) & 255) * $kr);
                $g = (int) min(255, (($c >> 8) & 255) * $kg);
                $b = (int) min(255, ($c & 255) * $kb);
                imagesetpixel($img, $x, $y, ($a << 24) | ($r << 16) | ($g << 8) | $b);
            }
        }

        // Contraste suave + nitidez leve.
        imagefilter($img, IMG_FILTER_CONTRAST, -8);
        imagefilter($img, IMG_FILTER_BRIGHTNESS, 4);
        imageconvolution($img, [[0, -0.5, 0], [-0.5, 3, -0.5], [0, -0.5, 0]], 1, 0);
    }
}

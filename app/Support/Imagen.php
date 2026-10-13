<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Optimizador de imágenes (Fase D). Acepta cualquier formato (JPG/PNG/WebP…),
// reescala a un máximo razonable y guarda WebP liviano en storage/app/public.
// Tango no tiene fotos: la web es el repositorio de imágenes.
class Imagen
{
    private const CALIDAD = 80;

    // Lado máximo de las fotos de producto/color. 1600px da margen para el zoom
    // estilo Mercado Libre (se muestran a ~450px → ~3,5x sin pixelar) sin pesar de
    // más en WebP q80 (~150–300 KB). Si la suben más chica, no se agranda (no deforma).
    private const LADO_PRODUCTO = 1600;

    /** Guarda la foto del producto como WebP y devuelve la ruta relativa (storage). */
    public static function guardarProducto(UploadedFile $archivo, string $codigo): string
    {
        return self::guardar($archivo, 'productos/' . Str::slug($codigo) . '.webp', self::LADO_PRODUCTO);
    }

    /**
     * Igual que guardarProducto pero desde bytes crudos (descarga programática,
     * ej. imagen oficial del fabricante). Devuelve null si los bytes no son una
     * imagen legible o es demasiado chica para el zoom (evita logos/pixeles).
     */
    public static function guardarProductoDesdeBytes(string $bytes, string $codigo, int $minLado = 400): ?string
    {
        $img = @imagecreatefromstring($bytes);
        if ($img === false) {
            return null;
        }
        if (min(imagesx($img), imagesy($img)) < $minLado) {
            imagedestroy($img);
            return null;
        }
        self::aTrueColor($img);

        $img = self::reescalar($img, self::LADO_PRODUCTO);

        ob_start();
        imagewebp($img, null, self::CALIDAD);
        $webp = ob_get_clean();
        imagedestroy($img);

        $relativa = 'productos/' . Str::slug($codigo) . '.webp';
        self::escribir('public', $relativa, $webp);

        return $relativa;
    }

    /** Guarda una foto de la biblioteca por color (rubro/grupo/color) como WebP. */
    public static function guardarFotoColor(UploadedFile $archivo, string $rubro, string $grupo, string $color): string
    {
        return self::guardar($archivo, self::rutaFotoColor($rubro, $grupo, $color), self::LADO_PRODUCTO);
    }

    /** Ruta relativa canónica de una foto de biblioteca (compartida por subida y recolor). */
    public static function rutaFotoColor(string $rubro, string $grupo, string $color): string
    {
        return 'fotos-color/' . Str::slug($rubro . '-' . $grupo . '-' . $color) . '.webp';
    }

    /** Guarda bytes WebP ya procesados (p.ej. una variante recoloreada) en la biblioteca. */
    public static function guardarFotoColorBytes(string $webpBytes, string $rubro, string $grupo, string $color): string
    {
        $relativa = self::rutaFotoColor($rubro, $grupo, $color);
        Storage::disk('public')->put($relativa, $webpBytes);

        return $relativa;
    }

    /** Guarda la imagen de un banner del hero (más ancha) como WebP. */
    public static function guardarBanner(UploadedFile $archivo, string $nombre): string
    {
        return self::guardar($archivo, 'banners/' . Str::slug($nombre) . '.webp', 1600);
    }

    /** Guarda una imagen de contenido editable (ej. popup) como WebP. */
    public static function guardarAjuste(UploadedFile $archivo, string $clave): string
    {
        return self::guardar($archivo, 'contenido/' . Str::slug($clave) . '.webp', 1000);
    }

    /** Guarda una foto EXTRA de la galería de un modelo (grupo) como WebP. Nombre único. */
    public static function guardarGrupoFoto(UploadedFile $archivo, string $grupo): string
    {
        return self::guardar($archivo, 'grupo-fotos/' . Str::slug($grupo) . '-' . uniqid() . '.webp', self::LADO_PRODUCTO);
    }

    /** Guarda la foto de la guía de un envío como WebP (legible para leer el Nº). */
    public static function guardarGuia(UploadedFile $archivo, string $numero): string
    {
        return self::guardar($archivo, 'guias/' . Str::slug($numero) . '.webp', 1400, 'local');
    }

    /** Guarda una foto de evidencia de una devolución (RMA) como WebP. */
    public static function guardarRma(UploadedFile $archivo, string $numero, int $i): string
    {
        return self::guardar($archivo, 'rmas/' . Str::slug($numero) . '-' . $i . '.webp', 1400, 'local');
    }

    /** Procesa cualquier imagen → WebP reescalado en la ruta dada. $disco: 'public'
     *  (servido por /storage) o 'local' (privado, servido por controller). */
    private static function guardar(UploadedFile $archivo, string $relativa, int $maxLado, string $disco = 'public'): string
    {
        $img = @imagecreatefromstring(file_get_contents($archivo->getRealPath()));
        if ($img === false) {
            throw new \RuntimeException('No se pudo leer la imagen.');
        }
        self::aTrueColor($img);

        $img = self::reescalar($img, $maxLado);

        ob_start();
        imagewebp($img, null, self::CALIDAD);
        $bytes = ob_get_clean();
        imagedestroy($img);

        self::escribir($disco, $relativa, $bytes);

        return $relativa;
    }

    /**
     * Escribe el archivo REEMPLAZANDO el anterior aunque lo haya creado otro usuario
     * del sistema (p.ej. una foto bajada por consola, de solo lectura para la web):
     * primero lo borra (alcanza con permiso sobre la carpeta) y después lo crea.
     * Si no se pudo escribir, falla en voz alta: el disco tiene throw=false y antes
     * el panel decía "guardado" mientras seguía la foto vieja.
     */
    private static function escribir(string $disco, string $relativa, string $bytes): void
    {
        $fs = Storage::disk($disco);
        if ($fs->exists($relativa)) {
            $fs->delete($relativa);
        }
        if (! $fs->put($relativa, $bytes)) {
            throw new \RuntimeException("No se pudo guardar la imagen ({$relativa}). Revisá permisos de storage.");
        }
        @chmod($fs->path($relativa), 0664);   // que la web y la consola puedan reemplazarla
    }

    /** PNG con paleta indexada → truecolor (imagewebp no soporta paleta). */
    private static function aTrueColor(\GdImage $img): void
    {
        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
    }

    /** Reescala manteniendo proporción si supera el lado máximo (preserva transparencia). */
    private static function reescalar(\GdImage $img, int $maxLado): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        if (max($w, $h) <= $maxLado) {
            return $img;
        }

        $ratio = $maxLado / max($w, $h);
        $nw = (int) round($w * $ratio);
        $nh = (int) round($h * $ratio);

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);

        return $dst;
    }
}

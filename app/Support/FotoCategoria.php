<?php

namespace App\Support;

use App\Models\Producto;
use Closure;

// Resuelve una FOTO REPRESENTATIVA para una categoría o un rubro (familia): la imagen
// de un producto suyo que tenga foto, priorizando los Destacados. Sirve para que las
// previsualizaciones de categoría (home + tiles de familia del catálogo) muestren una
// foto real en vez de un ícono. Devuelve null si ningún producto del grupo tiene foto
// todavía → la vista cae a un tile diseñado (degradado + ícono). Se llena solo a medida
// que se cargan fotos, sin trabajo manual. Cacheado por request.
class FotoCategoria
{
    /** @var array<string, ?string> */
    private static array $cache = [];

    public static function deCategoria(string $clave): ?string
    {
        return self::resolver('cat:' . $clave, fn ($q) => $q->where('categoria', $clave));
    }

    public static function deRubro(string $rubro): ?string
    {
        return self::resolver('rub:' . $rubro, fn ($q) => $q->where('rubro', $rubro));
    }

    /** Limpia la cache (para tests). */
    public static function olvidar(): void
    {
        self::$cache = [];
    }

    private static function resolver(string $clave, Closure $scope): ?string
    {
        if (array_key_exists($clave, self::$cache)) {
            return self::$cache[$clave];
        }

        // Camino rápido: un producto con foto PROPIA (la señal más curada), priorizando
        // Destacados. Una sola query indexada cubre las categorías con fotos subidas.
        $propia = Producto::publicable()->where($scope)
            ->whereNotNull('foto')->where('foto', '!=', '')
            ->orderByDesc('destacado')->orderBy('id')
            ->first();

        if ($propia) {
            return self::$cache[$clave] = $propia->fotoUrl();
        }

        // Camino con biblioteca por color (FotoColor): la foto no vive en la columna,
        // se resuelve en PHP. Se mira un set acotado, priorizando Destacados.
        $candidatos = Producto::publicable()->where($scope)
            ->orderByDesc('destacado')->orderBy('id')->limit(40)->get();

        foreach ($candidatos as $p) {
            if ($url = $p->fotoUrl()) {
                return self::$cache[$clave] = $url;
            }
        }

        return self::$cache[$clave] = null;
    }
}

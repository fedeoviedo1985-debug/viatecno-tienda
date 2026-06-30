<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Biblioteca de fotos por color (2 niveles). Una foto de (rubro, color) se reusa
 * en TODOS los modelos de ese rubro; una de (rubro, grupo, color) pisa solo a ese
 * modelo. El color se guarda canónico (colorLabel), así "VER"/"VERDE" comparten foto.
 *
 * La resolución se cachea en memoria por request (un solo SELECT) para no pegarle
 * a la base por cada producto al renderizar el catálogo.
 */
class FotoColor extends Model
{
    protected $table = 'fotos_color';

    protected $fillable = ['rubro', 'grupo', 'color', 'foto', 'generada'];

    protected $casts = ['generada' => 'boolean'];

    /** Mapa cacheado "rubro|grupo|color" => foto (todas las filas). */
    private static ?array $cache = null;

    private static function clave(string $rubro, string $grupo, string $color): string
    {
        return mb_strtoupper(trim($rubro)) . '|' . trim($grupo) . '|' . trim($color);
    }

    private static function mapa(): array
    {
        if (self::$cache === null) {
            self::$cache = self::query()
                ->get(['rubro', 'grupo', 'color', 'foto'])
                ->mapWithKeys(fn ($f) => [self::clave($f->rubro, $f->grupo, $f->color) => $f->foto])
                ->all();
        }

        return self::$cache;
    }

    /** Resuelve la ruta de la foto: primero el modelo puntual, después el rubro entero. */
    public static function rutaPara(string $rubro, string $grupo, ?string $color): ?string
    {
        if ($color === null || $color === '') {
            return null;
        }
        $m = self::mapa();

        return $m[self::clave($rubro, $grupo, $color)]
            ?? $m[self::clave($rubro, '', $color)]
            ?? null;
    }

    /** Carga/actualiza una foto de la biblioteca (borra la anterior si la reemplaza). */
    public static function fijar(string $rubro, string $grupo, string $color, string $foto, bool $generada = false): void
    {
        $reg = self::firstOrNew([
            'rubro' => mb_strtoupper(trim($rubro)), 'grupo' => trim($grupo), 'color' => trim($color),
        ]);
        if ($reg->foto && $reg->foto !== $foto) {
            Storage::disk('public')->delete($reg->foto);
        }
        $reg->foto = $foto;
        $reg->generada = $generada;
        $reg->save();
        self::olvidar();
    }

    /** Quita una foto de la biblioteca (y su archivo). */
    public static function borrar(string $rubro, string $grupo, string $color): void
    {
        $reg = self::where([
            'rubro' => mb_strtoupper(trim($rubro)), 'grupo' => trim($grupo), 'color' => trim($color),
        ])->first();
        if ($reg) {
            Storage::disk('public')->delete($reg->foto);
            $reg->delete();
            self::olvidar();
        }
    }

    /** Resetea el caché (tests / tras escribir). */
    public static function olvidar(): void
    {
        self::$cache = null;
    }
}

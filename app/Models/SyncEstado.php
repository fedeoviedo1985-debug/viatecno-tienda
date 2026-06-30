<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Marca de la última sincronización exitosa de cada dataset leído de Tango. Permite
// mostrar "datos actualizados hace X" y alertar si el sync quedó viejo (Task
// Scheduler caído, agente sin acceso a Tango, export fallando).
class SyncEstado extends Model
{
    protected $table = 'sync_estados';

    protected $fillable = ['dataset', 'filas', 'corrido_at'];

    protected function casts(): array
    {
        return ['corrido_at' => 'datetime'];
    }

    /** Registra que un dataset terminó de sincronizar recién. */
    public static function registrar(string $dataset, ?int $filas = null): void
    {
        static::updateOrCreate(['dataset' => $dataset], ['filas' => $filas, 'corrido_at' => now()]);
    }

    /** El sync más reciente entre todos los datasets (para el "actualizado hace X"). */
    public static function ultimo(): ?self
    {
        return static::orderByDesc('corrido_at')->first();
    }

    /** Horas desde la última sync (null si nunca corrió). */
    public static function horasDesdeUltimo(): ?float
    {
        $u = static::ultimo();
        return $u?->corrido_at ? $u->corrido_at->diffInHours(now()) : null;
    }
}

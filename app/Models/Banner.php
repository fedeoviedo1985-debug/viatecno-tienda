<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// Banner del hero de la home (imagen + título + link). Se edita en /gestion/banners.
class Banner extends Model
{
    protected $fillable = ['titulo', 'subtitulo', 'imagen', 'link', 'orden', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'orden' => 'integer'];
    }

    /** Activos, en orden de presentación. */
    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('activo', true)->orderBy('orden')->orderBy('id');
    }

    public function imagenUrl(): ?string
    {
        return $this->imagen ? Storage::disk('public')->url($this->imagen) : null;
    }
}

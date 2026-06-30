<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Foto EXTRA de un modelo (grupo): se comparte entre todos los colores. La portada
// de cada artículo es aparte (su foto propia o la de color). Solo galería adicional.
class GrupoFoto extends Model
{
    protected $table = 'grupo_fotos';

    protected $fillable = ['grupo', 'ruta', 'orden'];

    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }
}

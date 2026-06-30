<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Entrada del changelog del proyecto.
class Changelog extends Model
{
    protected $table = 'changelog';

    protected $fillable = ['fecha', 'tipo', 'titulo', 'descripcion'];

    protected function casts(): array
    {
        return ['fecha' => 'datetime'];
    }

    public const TIPOS = ['nuevo' => 'Nuevo', 'mejora' => 'Mejora', 'arreglo' => 'Arreglo'];
}

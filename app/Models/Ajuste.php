<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un ajuste editable (clave-valor tipado). Se lee/escribe vía App\Support\Ajustes.
class Ajuste extends Model
{
    protected $fillable = ['clave', 'valor', 'tipo', 'grupo', 'etiqueta', 'ayuda', 'orden'];
}

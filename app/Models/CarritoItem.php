<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Un renglón del carrito PERSISTENTE de un cliente (código => cantidad), con el
// precio de lista de referencia al agregar (para avisar si cambió). Ver App\Support\Carrito.
class CarritoItem extends Model
{
    protected $fillable = ['cliente_id', 'codigo', 'cantidad', 'precio_ref'];

    protected function casts(): array
    {
        return [
            'cantidad'   => 'integer',
            'precio_ref' => 'integer',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }
}

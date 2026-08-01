<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Un renglón del carrito PERSISTENTE de un cliente (código+variante => cantidad), con
// el precio de lista de referencia al agregar (para avisar si cambió). La 'variante'
// es el modelo elegido en un producto con selector (ej. vidrio "iPhone 13"); vacía en
// el resto. La identidad de la línea es (cliente_id, codigo, variante). Ver App\Support\Carrito.
class CarritoItem extends Model
{
    protected $fillable = ['cliente_id', 'codigo', 'variante', 'cantidad', 'precio_ref'];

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

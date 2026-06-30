<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Snapshot por artículo de un ajuste de precios (antes/después), para deshacer.
class AjustePrecioItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['ajuste_precio_id', 'producto_id', 'precio_antes', 'precio_despues'];

    protected function casts(): array
    {
        return ['precio_antes' => 'decimal:4', 'precio_despues' => 'decimal:4'];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}

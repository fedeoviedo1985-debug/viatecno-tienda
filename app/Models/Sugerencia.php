<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Sugerencia de producto del cliente (wishlist / insumo de demanda).
class Sugerencia extends Model
{
    protected $table = 'sugerencias';

    protected $fillable = [
        'cliente_id', 'cod_client', 'razon_social', 'cod_vended', 'texto', 'atendida',
    ];

    protected function casts(): array
    {
        return ['atendida' => 'boolean'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Un ajuste masivo de precios (registro para historial + deshacer).
class AjustePrecio extends Model
{
    protected $table = 'ajustes_precio';

    protected $fillable = [
        'alcance', 'referencia', 'porcentaje', 'cantidad', 'aplicado_por', 'revertido', 'revertido_at',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje'   => 'decimal:2',
            'revertido'    => 'boolean',
            'revertido_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(AjustePrecioItem::class);
    }

    public function alcanceLabel(): string
    {
        return match ($this->alcance) {
            'todo'      => 'Todo el catálogo',
            'categoria' => 'Categoría: ' . $this->referencia,
            'seleccion' => $this->referencia ?: 'Selección',
            default     => $this->alcance,
        };
    }
}

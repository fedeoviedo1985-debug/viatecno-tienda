<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoLinea extends Model
{
    protected $fillable = [
        'pedido_id', 'codigo', 'codigo_stock', 'descripcion', 'variante', 'rubro', 'color',
        'cantidad', 'cant_marcas', 'cant_tecnocel', 'precio_usd', 'precio_pesos', 'subtotal', 'iva_porcentaje',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer', 'cant_marcas' => 'integer', 'cant_tecnocel' => 'integer',
            'precio_usd' => 'decimal:4', 'precio_pesos' => 'integer', 'subtotal' => 'integer',
            'iva_porcentaje' => 'decimal:2',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** Unidades con factura (Marcas). Si nunca se dividió, son TODAS (default seguro). */
    public function unidadesMarcas(): int
    {
        return $this->cant_marcas ?? $this->cantidad;
    }

    /** Unidades sin factura (Tecnocel). */
    public function unidadesTecnocel(): int
    {
        return (int) $this->cant_tecnocel;
    }

    /** Precio unitario en Marcas: el final con IVA, tal cual. */
    public function precioMarcas(): int
    {
        return (int) $this->precio_pesos;
    }

    /**
     * Precio unitario en Tecnocel. Si se quitó el IVA (a convenir), es el NETO
     * real = precio / (1 + tasa); si no, el mismo precio que Marcas.
     */
    public function precioTecnocel(?float $ivaQuitado): int
    {
        if ($ivaQuitado && $ivaQuitado > 0) {
            return (int) round($this->precio_pesos / (1 + $ivaQuitado / 100));
        }
        return (int) $this->precio_pesos;
    }

    public function subtotalMarcas(): int
    {
        return $this->unidadesMarcas() * $this->precioMarcas();
    }

    public function subtotalTecnocel(?float $ivaQuitado): int
    {
        return $this->unidadesTecnocel() * $this->precioTecnocel($ivaQuitado);
    }
}

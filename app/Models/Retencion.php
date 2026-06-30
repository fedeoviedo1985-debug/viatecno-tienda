<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Retención que el cliente (agente de retención) descuenta al pagar: tipo + monto.
// El comprobante (certificado) se guarda aparte, en pedidos.retencion_comprobantes.
class Retencion extends Model
{
    protected $table = 'retenciones';

    protected $fillable = ['pedido_id', 'tipo', 'monto'];

    protected function casts(): array
    {
        return ['monto' => 'integer'];
    }

    public const TIPOS = [
        'suss'      => 'SUSS',
        'iibb'      => 'IIBB',
        'iva'       => 'IVA',
        'ganancias' => 'Ganancias',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function tipoLabel(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}

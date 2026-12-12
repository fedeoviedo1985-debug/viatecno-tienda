<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Comprobante electrónico ARCA emitido (o por emitir) para un pedido web. */
class Factura extends Model
{
    public const FACTURA_A = 1;
    public const FACTURA_B = 6;
    public const NC_B = 8;

    public const TIPOS = [1 => 'Factura A', 6 => 'Factura B', 3 => 'Nota de Crédito A', 8 => 'Nota de Crédito B'];

    public const LETRAS = [1 => 'A', 3 => 'A', 6 => 'B', 8 => 'B'];

    protected $fillable = [
        'pedido_id', 'entorno', 'tipo_cbte', 'pto_vta', 'numero', 'fecha', 'doc_tipo', 'doc_nro',
        'condicion_iva_receptor', 'imp_total', 'imp_neto', 'imp_iva', 'iva_detalle', 'cae', 'cae_vto',
        'estado', 'intentos', 'ultimo_error', 'emitida_at', 'enviada_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date', 'cae_vto' => 'date', 'emitida_at' => 'datetime', 'enviada_at' => 'datetime',
            'iva_detalle' => 'array', 'imp_total' => 'decimal:2', 'imp_neto' => 'decimal:2', 'imp_iva' => 'decimal:2',
            'numero' => 'integer', 'pto_vta' => 'integer', 'tipo_cbte' => 'integer', 'intentos' => 'integer',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function emitida(): bool
    {
        return $this->estado === 'emitida' && $this->cae;
    }

    public function tipoLabel(): string
    {
        return self::TIPOS[$this->tipo_cbte] ?? "Comprobante {$this->tipo_cbte}";
    }

    public function letra(): string
    {
        return self::LETRAS[$this->tipo_cbte] ?? '';
    }

    /** 0009-00000123 */
    public function numeroFormateado(): string
    {
        return sprintf('%04d-%08d', $this->pto_vta, (int) $this->numero);
    }
}

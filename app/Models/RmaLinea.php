<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Renglón reclamado de un RMA: un artículo de la factura, con su cantidad, el
// motivo y la resolución que PIDE el cliente. La resolución FINAL la define el
// staff al resolver (puede diferir: ej. pidió reemplazo pero no hay stock -> NC).
class RmaLinea extends Model
{
    protected $table = 'rma_lineas';

    protected $fillable = [
        'rma_id', 'cod_articu', 'descripcion', 'cantidad', 'cant_facturada',
        'motivo_cat', 'motivo_texto', 'resolucion_pref', 'resolucion_final',
    ];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:2', 'cant_facturada' => 'decimal:2'];
    }

    public const MOTIVOS = [
        'falla'      => 'Falla / no funciona',
        'danado'     => 'Llegó dañado o roto',
        'equivocado' => 'Llegó equivocado',
        'incompleto' => 'Faltaba / incompleto',
        'otro'       => 'Otro',
    ];

    public const RESOLUCIONES = [
        'nota_credito' => 'Nota de crédito',
        'reemplazo'    => 'Reemplazo del producto',
    ];

    public function rma(): BelongsTo
    {
        return $this->belongsTo(Rma::class);
    }

    public function motivoLabel(): string
    {
        return self::MOTIVOS[$this->motivo_cat] ?? $this->motivo_cat;
    }

    public function resolucionPrefLabel(): string
    {
        return self::RESOLUCIONES[$this->resolucion_pref] ?? $this->resolucion_pref;
    }

    public function resolucionFinalLabel(): ?string
    {
        if (! $this->resolucion_final) {
            return null;
        }
        return self::RESOLUCIONES[$this->resolucion_final] ?? $this->resolucion_final;
    }
}

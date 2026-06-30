<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Solicitud de devolución atada a una factura REAL (RMA v2). El cliente la crea
// con sus renglones (rma_lineas) y evidencia fotográfica; el back office la
// autoriza, recibe el producto físicamente y recién entonces la resuelve
// (nota de crédito o reemplazo). Anti-abuso: ver App\Support\Devoluciones.
class Rma extends Model
{
    protected $table = 'rmas';

    protected $fillable = [
        'numero', 'cliente_id', 'cod_client', 'razon_social', 'cod_vended',
        'empresa', 't_comp', 'n_comp', 'fecha_factura',
        'tipo', 'comprobante', 'articulo', 'motivo', 'fotos',
        'estado', 'resolucion', 'resolucion_ref', 'nota', 'resuelto_at', 'recibido_at', 'recibido_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_factura' => 'date',
            'fotos'         => 'array',
            'resuelto_at'   => 'datetime',
            'recibido_at'   => 'datetime',
        ];
    }

    public const ESTADOS = [
        'solicitada' => 'Solicitada',
        'autorizada' => 'Autorizada',
        'recibida'   => 'Producto recibido',
        'resuelta'   => 'Resuelta',
        'rechazada'  => 'Rechazada',
        'cancelada'  => 'Cancelada por el cliente',
    ];

    /** Reclamos NUEVOS pendientes de atender (para el badge vivo del panel). */
    public function scopeSolicitadas($q)
    {
        return $q->where('estado', 'solicitada');
    }

    /** Acota al alcance del staff: Dev/CEO ven todo; el vendedor, solo su cartera. */
    public function scopeDelStaff($q, ?User $staff)
    {
        if (! $staff || $staff->veTodo()) {
            return $q;
        }

        return $q->where('cod_vended', $staff->cod_vended);
    }

    /**
     * Monto "según la factura" (lo que se pagó) de lo reclamado, para la NC — decisión
     * Lucas: NO es un sugerido, es el precio pagado. Sale de venta_lineas (importe del
     * renglón × proporción reclamada). Devuelve ['lineas'=>[id=>monto|null], 'total'=>float].
     */
    public function montosNC(): array
    {
        $this->loadMissing('lineas');
        $vls = VentaLinea::where('empresa', $this->empresa)
            ->where('t_comp', $this->t_comp)
            ->where('n_comp', $this->n_comp)
            ->get()->keyBy('cod_articu');

        $porLinea = [];
        $total = 0.0;
        foreach ($this->lineas as $l) {
            $vl = $vls->get($l->cod_articu);
            $fact = (float) $l->cant_facturada;
            $m = ($vl && $fact > 0) ? round((float) $vl->importe * ((float) $l->cantidad / $fact), 2) : null;
            $porLinea[$l->id] = $m;
            $total += (float) ($m ?? 0);
        }

        return ['lineas' => $porLinea, 'total' => round($total, 2)];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(RmaLinea::class);
    }

    public function estadoLabel(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** Sigue en curso (no resuelta ni rechazada). Cuenta para el límite anti-abuso. */
    public function abierta(): bool
    {
        return in_array($this->estado, ['solicitada', 'autorizada', 'recibida'], true);
    }

    /** URLs de las fotos de evidencia (servidas por controller con autorización). */
    public function fotosUrls(): array
    {
        return collect($this->fotos ?? [])
            ->map(fn ($r, $i) => route('archivo.rma-foto', ['rma' => $this->id, 'i' => $i]))
            ->values()
            ->all();
    }

    /** Próximo número correlativo R-00001. */
    public static function proximoNumero(): string
    {
        return 'R-' . str_pad((string) ((self::max('id') ?? 0) + 1), 5, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Movimiento de cuenta corriente (espejo de GVA12). FAC/N/D = Debe; REC/N/C = Haber.
class CcMovimiento extends Model
{
    protected $table = 'cc_movimientos';

    protected $fillable = [
        'empresa', 'moneda', 'cod_client', 'cod_vended', 'fecha_emis',
        't_comp', 'n_comp', 'estado', 'leyenda', 'importe', 'cotiz', 'importe_usd', 'signo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emis' => 'date', 'importe' => 'decimal:2', 'importe_usd' => 'decimal:2',
            'cotiz' => 'decimal:4', 'signo' => 'integer',
        ];
    }

    /**
     * Moneda de la CUENTA según el prefijo del código (convención Tango): los
     * clientes que operan en moneda extranjera tienen código 1xxxx y operan SOLO
     * en dólares; el resto (0xxxx) solo en pesos. Una cuenta = una sola moneda.
     */
    public static function monedaDe(string $cod): string
    {
        $cod = trim($cod);

        return (strlen($cod) === 5 && $cod[0] === '1') ? 'USD' : 'ARS';
    }

    /** ¿Esta cuenta opera en dólares? */
    public function esDolar(): bool
    {
        return $this->moneda === 'USD';
    }

    public const ESTADOS = [
        'CAN' => 'Cancelado', 'IMP' => 'Imputado', 'PEN' => 'Pendiente',
        'PAG' => 'Pagado', 'CTA' => 'A cuenta',
    ];

    // En Tango, ESTADO='***' marca el comprobante CONTADO (se pagó en el acto y
    // NO genera cuenta corriente). El saldo de CC se calcula SOLO sobre los
    // comprobantes a plazo; el contado nunca es deuda.
    public const CONTADO = '***';

    /** Solo los movimientos que realmente forman parte de la cuenta corriente (excluye contado). */
    public function scopeCuentaCorriente($q)
    {
        return $q->where(function ($w) {
            $w->whereNull('estado')->orWhere('estado', '<>', self::CONTADO);
        });
    }

    public function estadoLabel(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }
}

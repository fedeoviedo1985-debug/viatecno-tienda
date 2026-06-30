<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

// Cupón de descuento (% y/o envío gratis) con monto mínimo y vigencia.
class Cupon extends Model
{
    protected $table = 'cupones';

    protected $fillable = [
        'codigo', 'descripcion', 'porcentaje', 'envio_gratis',
        'monto_minimo', 'desde', 'hasta', 'usos_max', 'usos', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje'   => 'decimal:2',
            'envio_gratis' => 'boolean',
            'monto_minimo' => 'integer',
            'usos_max'     => 'integer',
            'usos'         => 'integer',
            'activo'       => 'boolean',
            'desde'        => 'date',
            'hasta'        => 'date',
        ];
    }

    public static function buscar(string $codigo): ?self
    {
        return static::whereRaw('UPPER(codigo) = ?', [mb_strtoupper(trim($codigo))])->first();
    }

    /**
     * Valida el cupón para un subtotal dado. Devuelve null si es válido, o un
     * mensaje de error explicando por qué no aplica.
     */
    public function motivoNoAplica(int $subtotal): ?string
    {
        $hoy = Carbon::today();
        if (! $this->activo) {
            return 'El cupón no está activo.';
        }
        if ($this->desde && $hoy->lt($this->desde)) {
            return 'El cupón todavía no está vigente.';
        }
        if ($this->hasta && $hoy->gt($this->hasta)) {
            return 'El cupón está vencido.';
        }
        if (! is_null($this->usos_max) && $this->usos >= $this->usos_max) {
            return 'El cupón alcanzó su límite de usos.';
        }
        if ($subtotal < $this->monto_minimo) {
            $faltan = $this->monto_minimo - $subtotal;
            return 'Te faltan $' . number_format($faltan, 0, ',', '.') . ' para usar este cupón.';
        }
        return null;
    }

    public function aplica(int $subtotal): bool
    {
        return $this->motivoNoAplica($subtotal) === null;
    }

    /** Monto de descuento en pesos para un subtotal dado. */
    public function descuento(int $subtotal): int
    {
        if (! $this->aplica($subtotal) || $this->porcentaje <= 0) {
            return 0;
        }
        return (int) round($subtotal * (float) $this->porcentaje / 100);
    }
}

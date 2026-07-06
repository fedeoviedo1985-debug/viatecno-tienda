<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Solicitud de revocación de compra (Botón de Arrepentimiento, Res. 424/2020).
class Arrepentimiento extends Model
{
    protected $table = 'arrepentimientos';

    protected $fillable = ['numero', 'nombre', 'email', 'telefono', 'pedido_numero', 'detalle', 'atendido_at', 'atendido_por'];

    protected function casts(): array
    {
        return ['atendido_at' => 'datetime'];
    }

    /** Próximo número de constancia (AR-000001). El unique respalda la carrera. */
    public static function proximoNumero(): string
    {
        $ultimo = static::orderByDesc('id')->value('numero');
        $n = $ultimo ? ((int) substr($ultimo, 3)) + 1 : 1;

        return 'AR-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
    }
}

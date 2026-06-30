<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Cuenta bancaria de la empresa para transferencias (la copian clientes/vendedores).
class CuentaBancaria extends Model
{
    protected $table = 'cuentas_bancarias';

    protected $fillable = [
        'banco', 'titular', 'cuit', 'tipo_cuenta', 'numero',
        'clave_tipo', 'clave', 'alias', 'nota', 'orden', 'activo',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'orden' => 'integer'];
    }

    public function scopeActivas($q)
    {
        return $q->where('activo', true)->orderBy('orden')->orderBy('id');
    }
}

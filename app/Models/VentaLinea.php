<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Renglón de un comprobante de Tango (GVA53). Usado para reconstruir el remito
// de Tecnocel. Se relaciona con Venta por (empresa, t_comp, n_comp).
class VentaLinea extends Model
{
    protected $fillable = [
        'empresa', 't_comp', 'n_comp', 'cod_articu', 'descripcion',
        'cantidad', 'precio', 'importe',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio'   => 'decimal:2',
            'importe'  => 'decimal:2',
        ];
    }
}

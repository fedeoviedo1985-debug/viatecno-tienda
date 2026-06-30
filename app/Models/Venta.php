<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Espejo de una venta de Tango (GVA12). Solo lectura desde la web (el job de
// sincronización la mantiene). empresa = marcas | tecnocel. Los importes se
// agregan como importe*signo (N/C resta). Base del panel de vendedores y comisiones.
class Venta extends Model
{
    protected $fillable = [
        'empresa', 'cod_client', 'cod_vended', 'fecha_emis',
        't_comp', 'n_comp', 'importe', 'importe_iva', 'importe_neto', 'signo',
        'cae', 'cae_vto', 'pto_vta',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emis'   => 'date',
            'importe'      => 'decimal:2',
            'importe_iva'  => 'decimal:2',
            'importe_neto' => 'decimal:2',
            'signo'        => 'integer',
            'cae_vto'      => 'date',
        ];
    }

    /** Renglones de este comprobante (match por empresa+t_comp+n_comp, sin FK). */
    public function renglones()
    {
        return VentaLinea::where('empresa', $this->empresa)
            ->where('t_comp', $this->t_comp)
            ->where('n_comp', $this->n_comp)
            ->get();
    }

    /** Ruta del PDF real de la factura de Marcas (si fue archivado por Tango). */
    public function rutaPdfMarcas(): string
    {
        return storage_path('app/facturas/marcas/' . $this->n_comp . '.pdf');
    }

    /**
     * ¿Hay comprobante descargable? Sí en ambos casos: Tecnocel = remito
     * reconstruido; Marcas = PDF real archivado por Tango o, si no, factura
     * reconstruida (duplicado con CAE) desde los renglones.
     */
    public function tieneComprobante(): bool
    {
        return true;
    }
}

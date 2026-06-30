<?php

namespace App\Support\Tango;

/**
 * Resultado del generador para UNA base de Tango: el SQL listo para revisar
 * (dry-run) o ejecutar. NO ejecuta nada por sí mismo.
 */
class SqlPedidoTango
{
    /**
     * @param string   $base       'marcas' | 'tecnocel'
     * @param string   $db         Nombre real de la base SQL Server
     * @param string   $nroPedido  NRO_PEDIDO formateado (espacio inicial + 13 dígitos)
     * @param int      $total      TOTAL_PEDI en pesos
     * @param int      $renglones  Cantidad de renglones (GVA03)
     * @param string   $gva21      INSERT del encabezado
     * @param string[] $gva03      INSERTs de los renglones, en orden
     * @param string[] $advertencias  Avisos no fatales para mostrar en el preview
     */
    public function __construct(
        public string $base,
        public string $db,
        public string $nroPedido,
        public int $total,
        public int $renglones,
        public string $gva21,
        public array $gva03,
        public array $advertencias = [],
    ) {}

    /** Script SQL completo (encabezado + renglones), para mostrar o ejecutar dentro de una transacción. */
    public function sql(): string
    {
        return implode(";\n", array_merge([$this->gva21], $this->gva03)) . ';';
    }

    /** Resumen legible para el preview ("Marcas · pedido  0000500004668 · 3 renglones · $123.456"). */
    public function resumen(): string
    {
        $etiqueta = $this->base === 'marcas' ? 'Marcas (con factura)' : 'Tecnocel (sin factura)';

        return sprintf(
            '%s · pedido %s · %d renglón(es) · $%s',
            $etiqueta,
            trim($this->nroPedido),
            $this->renglones,
            number_format($this->total, 0, ',', '.'),
        );
    }
}

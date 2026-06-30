<?php

namespace App\Support\Tango;

/**
 * Datos del cliente que viven en Tango (GVA14 / DIRECCION_ENTREGA) y que el
 * encabezado del pedido (GVA21) necesita. Se resuelven en vivo contra Tango por
 * COD_CLIENT al momento de generar el pedido; en los tests se inyectan a mano.
 *
 * Mantener este DTO "tonto" (solo datos) hace que el generador PedidoTangoSql
 * sea puro y testeable sin conexión a SQL Server.
 */
class ContextoTango
{
    public function __construct(
        /** COD_VENDED del cliente en GVA14 (el de la web ya lo tiene). */
        public string $codVended = '',
        /** COD_TRANSP del cliente en GVA14; 0 si no tiene transporte fijo. */
        public string $codTransp = '0',
        /**
         * ID_CATEGORIA_IVA del cliente en GVA14. Define el TALONARIO en Marcas:
         * 1 (Responsable Inscripto) -> 1 ; 9 -> 10 ; cualquier otra -> 4.
         */
        public int $idCategoriaIva = 1,
        /** ID_DIRECCION_ENTREGA del cliente (DIRECCION_ENTREGA); null = sin dirección fijada. */
        public ?int $idDireccionEntrega = null,
    ) {}
}

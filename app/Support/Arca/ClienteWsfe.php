<?php

namespace App\Support\Arca;

/**
 * Operaciones de WSFEv1 que usa el facturador. La implementación real es {@see Wsfe};
 * en tests se reemplaza por un doble.
 */
interface ClienteWsfe
{
    /** Último número autorizado para el punto de venta y tipo de comprobante (0 si ninguno). */
    public function ultimoAutorizado(int $ptoVta, int $tipoCbte): int;

    /**
     * Pide el CAE de UN comprobante (FECAESolicitar).
     *
     * @param  array  $cabecera  ['PtoVta' => .., 'CbteTipo' => ..]
     * @param  array  $detalle   FECAEDetRequest
     * @return array{resultado: string, cae: ?string, cae_vto: ?string, errores: string[]}
     *
     * @throws ArcaException ante fallas técnicas (red, autenticación, ARCA caída)
     */
    public function solicitarCae(array $cabecera, array $detalle): array;

    /**
     * Consulta un comprobante ya emitido (FECompConsultar). null si no existe.
     *
     * @return array{cae: string, cae_vto: string, imp_total: float, doc_nro: string, fecha: string}|null
     */
    public function consultar(int $ptoVta, int $tipoCbte, int $numero): ?array;

    /** Estado de los servidores (FEDummy). */
    public function dummy(): array;
}

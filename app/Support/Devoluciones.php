<?php

namespace App\Support;

use App\Models\Rma;
use App\Models\RmaLinea;
use App\Models\Venta;
use Carbon\Carbon;

// Reglas de negocio y barreras anti-abuso de las devoluciones (RMA). Todo lo
// configurable sale de Ajustes (plazos, topes), así que la empresa lo edita sin
// tocar código. La decisión final SIEMPRE es humana: esto solo pone las barreras.
class Devoluciones
{
    public static function activo(): bool
    {
        return Ajustes::bool('devoluciones_activo', true);
    }

    public static function plazoError(): int
    {
        return max(0, (int) Ajustes::get('devoluciones_plazo_error_dias', '15'));
    }

    public static function plazoGarantia(): int
    {
        return max(0, (int) Ajustes::get('devoluciones_plazo_garantia_dias', '180'));
    }

    public static function maxAbiertas(): int
    {
        return max(0, (int) Ajustes::get('devoluciones_max_abiertas', '5'));
    }

    /** Plazo (días) según el motivo: error de pedido = corto; falla/garantía = largo. */
    public static function plazoParaMotivo(string $cat): int
    {
        return in_array($cat, ['equivocado', 'incompleto'], true)
            ? self::plazoError()
            : self::plazoGarantia();
    }

    /** ¿La factura está dentro del plazo para ese motivo? */
    public static function dentroDePlazo(?Carbon $fechaFactura, string $cat): bool
    {
        if (! $fechaFactura) {
            return false;
        }
        $dias = (int) $fechaFactura->copy()->startOfDay()->diffInDays(Carbon::now()->startOfDay());
        return $dias <= self::plazoParaMotivo($cat);
    }

    /**
     * Cuánto de un artículo de una factura todavía se puede reclamar:
     * cantidad facturada − lo ya reclamado en RMAs NO rechazados de esa misma
     * factura+artículo. Es el tope duro que impide devolver de más o dos veces.
     *
     * EXCEPCIÓN (decisión Lucas 2026-06-19): un reclamo RESUELTO POR REEMPLAZO no
     * consume cupo — el reemplazo conserva garantía, así que si vuelve a fallar dentro
     * del plazo se puede reclamar de nuevo. Solo la NOTA DE CRÉDITO cierra el ciclo y
     * descuenta definitivamente. Los reclamos AÚN ABIERTOS sí reservan cupo (evita
     * abrir varios por el mismo ítem en paralelo).
     */
    public static function cantidadReclamable(string $empresa, string $tComp, string $nComp, string $codArticu, float $cantFacturada): float
    {
        $yaReclamado = RmaLinea::where('cod_articu', $codArticu)
            ->whereHas('rma', function ($q) use ($empresa, $tComp, $nComp) {
                $q->where('empresa', $empresa)
                    ->where('t_comp', $tComp)
                    ->where('n_comp', $nComp)
                    ->whereNotIn('estado', ['rechazada', 'cancelada']);   // ni rechazada ni cancelada reservan cupo
            })
            // Excluye SOLO lo resuelto por reemplazo: cuenta lo resuelto por NC y lo abierto.
            ->where(fn ($w) => $w
                ->where('resolucion_final', '!=', 'reemplazo')
                ->orWhereNull('resolucion_final')
                ->orWhereHas('rma', fn ($q) => $q->where('estado', '!=', 'resuelta')))
            ->sum('cantidad');

        return max(0, $cantFacturada - (float) $yaReclamado);
    }

    /** La evidencia fotográfica es obligatoria cuando el motivo es falla o daño. */
    public static function requiereFoto(string $cat): bool
    {
        return in_array($cat, ['falla', 'danado'], true);
    }

    /** Rubros marcados como no retornables (lista editable, en mayúsculas). */
    public static function rubrosNoRetornables(): array
    {
        $raw = trim((string) Ajustes::get('devoluciones_rubros_no_retornables', ''));
        if ($raw === '') {
            return [];
        }
        return array_values(array_filter(array_map(
            fn ($s) => mb_strtoupper(trim($s)),
            explode(',', $raw)
        )));
    }

    /** ¿Este artículo (por su descripción) admite devolución? */
    public static function esRetornable(string $descripcion): bool
    {
        $d = mb_strtoupper($descripcion);
        foreach (self::rubrosNoRetornables() as $r) {
            if ($r !== '' && str_contains($d, $r)) {
                return false;
            }
        }
        return true;
    }

    /** Reclamos abiertos (sin resolver ni rechazar) del cliente. */
    public static function abiertasDe(int $clienteId): int
    {
        return Rma::where('cliente_id', $clienteId)
            ->whereIn('estado', ['solicitada', 'autorizada', 'recibida'])
            ->count();
    }

    public static function alcanzoLimite(int $clienteId): bool
    {
        $max = self::maxAbiertas();
        return $max > 0 && self::abiertasDe($clienteId) >= $max;
    }

    /**
     * Radar anti-abuso para el staff: reclamos (no rechazados) vs facturas del
     * cliente. Una proporción alta es una señal para mirar con lupa.
     */
    public static function tasa(string $codClient): array
    {
        $reclamos = Rma::where('cod_client', $codClient)
            ->where('estado', '!=', 'rechazada')
            ->count();
        $facturas = Venta::where('cod_client', $codClient)
            ->where('t_comp', 'FAC')
            ->count();

        return ['reclamos' => $reclamos, 'facturas' => $facturas];
    }
}

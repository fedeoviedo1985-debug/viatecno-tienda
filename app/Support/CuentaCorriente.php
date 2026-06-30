<?php

namespace App\Support;

use App\Models\CcMovimiento;
use App\Models\Cliente;
use Illuminate\Support\Collection;

// Cuenta corriente BI-MONEDA. Cada cuenta opera en UNA sola moneda según el
// prefijo del código: 0xxxx = pesos, 1xxxx = dólares ("opera en moneda
// extranjera"). El saldo en dólares se calcula sobre `importe_usd` (= importe/cotiz);
// el peso sobre `importe`. El contado (ESTADO='***') nunca es cuenta corriente.
class CuentaCorriente
{
    /** Columna de monto según la moneda. */
    private static function col(string $moneda): string
    {
        return $moneda === 'USD' ? 'importe_usd' : 'importe';
    }

    /** Moneda de la cuenta de un cliente ('ARS' | 'USD'). */
    public static function moneda(string $codClient): string
    {
        return CcMovimiento::monedaDe($codClient);
    }

    /** Movimientos de la cuenta del cliente con debe/haber/saldo running (en su moneda). */
    public static function de(string $codClient, ?string $empresa = null): Collection
    {
        $moneda = self::moneda($codClient);
        $col = self::col($moneda);

        $q = CcMovimiento::cuentaCorriente()
            ->where('cod_client', $codClient)
            ->orderBy('fecha_emis')->orderBy('id');
        if ($empresa) {
            $q->where('empresa', $empresa);
        }

        $saldo = 0.0;
        return $q->get()->map(function ($m) use (&$saldo, $col, $moneda) {
            $imp = (float) $m->{$col};
            $saldo += $imp * $m->signo;
            $m->debe   = $m->signo > 0 ? $imp : 0.0;
            $m->haber  = $m->signo < 0 ? $imp : 0.0;
            $m->saldo  = $saldo;
            $m->moneda = $moneda;
            return $m;
        });
    }

    /** Saldo actual del cliente en SU moneda (positivo = debe; negativo = a favor). */
    public static function saldo(string $codClient): float
    {
        $col = self::col(self::moneda($codClient));

        return (float) CcMovimiento::cuentaCorriente()
            ->where('cod_client', $codClient)
            ->selectRaw("SUM({$col}*signo) s")->value('s');
    }

    /**
     * Clientes con saldo DEUDOR (> $min) en una moneda. Acotado por vendedor
     * (null = global, Dev/CEO). Ordenado por monto desc.
     */
    public static function deudores(?string $codVended = null, string $moneda = 'ARS', float $min = 0.01): Collection
    {
        $rows = self::saldosPorCliente($codVended, $moneda)
            ->filter(fn ($r) => (float) $r->saldo > $min)
            ->sortByDesc('saldo')
            ->values();

        return self::conNombres($rows, $moneda);
    }

    /**
     * Clientes con saldo A FAVOR (< -$min) en una moneda. El `saldo` devuelto es
     * la MAGNITUD positiva del crédito.
     */
    public static function acreedores(?string $codVended = null, string $moneda = 'ARS', float $min = 0.01): Collection
    {
        $rows = self::saldosPorCliente($codVended, $moneda)
            ->filter(fn ($r) => (float) $r->saldo < -$min)
            ->map(fn ($r) => (object) ['cod_client' => $r->cod_client, 'saldo' => abs((float) $r->saldo)])
            ->sortByDesc('saldo')
            ->values();

        return self::conNombres($rows, $moneda);
    }

    /** Saldo neto (signed) por cliente en una moneda, acotado por vendedor. Excluye contado. */
    private static function saldosPorCliente(?string $codVended, string $moneda): Collection
    {
        $col = self::col($moneda);

        $q = CcMovimiento::cuentaCorriente()->where('moneda', $moneda);

        if ($codVended !== null) {
            $codigos = Cliente::where('cod_vended', $codVended)->pluck('cod_client');
            $q->whereIn('cod_client', $codigos);
        }

        return $q->groupBy('cod_client')
            ->selectRaw("cod_client, SUM({$col}*signo) as saldo")
            ->get();
    }

    /** Completa razón social a una colección de filas {cod_client, saldo}. */
    private static function conNombres(Collection $rows, string $moneda): Collection
    {
        $nombres = Cliente::whereIn('cod_client', $rows->pluck('cod_client'))
            ->pluck('razon_social', 'cod_client');

        return $rows->map(fn ($r) => (object) [
            'cod_client'   => $r->cod_client,
            'razon_social' => $nombres->get($r->cod_client, 'Cliente ' . $r->cod_client),
            'saldo'        => (float) $r->saldo,
            'moneda'       => $moneda,
        ]);
    }
}

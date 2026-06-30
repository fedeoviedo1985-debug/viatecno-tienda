<?php

namespace App\Support;

use App\Models\Cliente;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Análisis de ventas sobre la tabla espejo de Tango (GVA12). Acotado por vendedor
// (cod_vended; null = todos, para Dev/CEO). Base del panel del vendedor, las
// comisiones (E3) y las métricas de CEO. Los importes se agregan como importe*signo
// (la N/C resta). "neto" = sin IVA (base de la comisión Marcas).
class AnalisisVentas
{
    /** Umbrales del semáforo de actividad del cliente (días desde la última compra). */
    public const DIAS_TIBIO = 30;
    public const DIAS_DORMIDO = 90;

    private static function base(?string $codVended)
    {
        $q = Venta::query();
        if ($codVended !== null) {
            $q->where('cod_vended', $codVended);
        }
        return $q;
    }

    /** Totales de un período [desde, hasta]: total c/IVA, neto, nº de facturas, ticket promedio. */
    public static function resumen(?string $codVended, Carbon $desde, Carbon $hasta): array
    {
        $r = self::base($codVended)
            ->whereDate('fecha_emis', '>=', $desde->toDateString())
            ->whereDate('fecha_emis', '<=', $hasta->toDateString())
            ->selectRaw('SUM(importe*signo) total, SUM(importe_neto*signo) neto, '
                . "SUM(CASE WHEN t_comp='FAC' THEN 1 ELSE 0 END) facturas")
            ->first();

        $total = (float) ($r->total ?? 0);
        $facturas = (int) ($r->facturas ?? 0);

        return [
            'total'    => $total,
            'neto'     => (float) ($r->neto ?? 0),
            'facturas' => $facturas,
            'ticket'   => $facturas > 0 ? $total / $facturas : 0.0,
        ];
    }

    /** Resumen del mes en curso (1 → hoy) y del mes anterior completo, para comparar. */
    public static function mesActualVsAnterior(?string $codVended): array
    {
        $hoy = Carbon::today();
        return [
            'mes_actual'   => self::resumen($codVended, $hoy->copy()->startOfMonth(), $hoy),
            'mes_anterior' => self::resumen(
                $codVended,
                $hoy->copy()->subMonthNoOverflow()->startOfMonth(),
                $hoy->copy()->subMonthNoOverflow()->endOfMonth()
            ),
        ];
    }

    /**
     * Cartera de clientes del vendedor: por cada cliente, última compra, días desde
     * entonces, total histórico, nº de compras y estado (activo/tibio/dormido).
     * Devuelve una Collection de objetos ordenada por última compra (más reciente primero).
     */
    public static function cartera(?string $codVended): Collection
    {
        $agg = self::base($codVended)
            ->selectRaw('cod_client, MAX(fecha_emis) ultima, SUM(importe*signo) total, '
                . "SUM(CASE WHEN t_comp='FAC' THEN 1 ELSE 0 END) compras")
            ->groupBy('cod_client')
            ->get();

        if ($agg->isEmpty()) {
            return collect();
        }

        // Datos del cliente (nombre/localidad) en un solo query.
        $clientes = Cliente::whereIn('cod_client', $agg->pluck('cod_client'))
            ->get(['cod_client', 'razon_social', 'localidad'])
            ->keyBy('cod_client');

        $hoy = Carbon::today();

        return $agg->map(function ($v) use ($clientes, $hoy) {
            $ultima = $v->ultima ? Carbon::parse($v->ultima) : null;
            $dias = $ultima ? $ultima->diffInDays($hoy) : null;
            $cli = $clientes->get($v->cod_client);

            return (object) [
                'cod_client'   => $v->cod_client,
                'razon_social' => $cli->razon_social ?? '(cliente fuera del padrón)',
                'localidad'    => $cli->localidad ?? '',
                'ultima'       => $ultima,
                'dias'         => $dias,
                'total'        => (float) $v->total,
                'compras'      => (int) $v->compras,
                'estado'       => self::estado($dias),
            ];
        })->sortByDesc(fn ($c) => $c->ultima?->timestamp ?? 0)->values();
    }

    /** Tasa de comisión sobre la base (Federico): 7%. */
    public const TASA_COMISION = 0.07;

    /**
     * Base de comisión de un vendedor en [desde, hasta] (Fase E3):
     *   base = (Marcas IMPORTE − IVA)  +  (Tecnocel IMPORTE)
     * Marcas con factura → se descuenta el IVA (importe_neto); Tecnocel sin
     * factura → importe pleno. La N/C resta (signo). comisión = base × 7%.
     */
    public static function baseComision(?string $codVended, Carbon $desde, Carbon $hasta): array
    {
        $rango = fn ($q) => $q->whereDate('fecha_emis', '>=', $desde->toDateString())
            ->whereDate('fecha_emis', '<=', $hasta->toDateString());

        $marcas = (float) $rango(self::base($codVended)->where('empresa', 'marcas'))
            ->selectRaw('SUM(importe_neto*signo) s')->value('s');

        $tecnocel = (float) $rango(self::base($codVended)->where('empresa', 'tecnocel'))
            ->selectRaw('SUM(importe*signo) s')->value('s');

        $base = $marcas + $tecnocel;

        return [
            'marcas'   => $marcas,
            'tecnocel' => $tecnocel,
            'base'     => $base,
            'comision' => $base * self::TASA_COMISION,
        ];
    }

    /**
     * Comisión de un vendedor en un mes calendario CON ARRASTRE del saldo negativo
     * (decisión de Lucas 2026-06-23). Un mes con devoluciones > ventas da comisión
     * bruta NEGATIVA: no se paga en negativo ni se descuenta del sueldo básico; ese
     * negativo se acumula como saldo a recuperar y se descuenta de la comisión de los
     * meses siguientes hasta saldarlo. Se calcula iterando los meses con movimiento del
     * vendedor desde el inicio hasta el mes pedido (el arrastre se autocancela apenas un
     * mes positivo lo absorbe).
     *   a_pagar = max(0, bruta_mes + arrastre_previo)   (arrastre_previo ≤ 0)
     * Agrupa por mes en PHP para ser portable (SQLite en tests / MySQL en prod), igual
     * que porMes(). Devuelve: bruta (base×tasa del mes, puede ser <0), arrastre_previo
     * (≤0, saldo que venía), a_pagar (≥0, lo que se liquida este mes) y arrastre_nuevo
     * (≤0, lo que pasa al mes siguiente).
     */
    public static function comisionMensual(?string $codVended, int $anio, int $mes): array
    {
        $objetivo = sprintf('%04d-%02d', $anio, $mes);

        // Base de cada mes: marcas usa el neto (sin IVA), tecnocel el importe pleno; la
        // N/C resta vía signo; la N/D suma (signo +1). Idéntico a baseComision pero por mes.
        $acc = [];
        foreach (self::base($codVended)->get(['fecha_emis', 'empresa', 'importe', 'importe_neto', 'signo']) as $r) {
            $ym = Carbon::parse($r->fecha_emis)->format('Y-m');
            if ($ym > $objetivo) {
                continue;
            }
            $val = ($r->empresa === 'marcas' ? (float) $r->importe_neto : (float) $r->importe) * (int) $r->signo;
            $acc[$ym] = ($acc[$ym] ?? 0.0) + $val;
        }
        ksort($acc);

        $arrastre = 0.0;   // saldo de comisión a recuperar (≤ 0)
        foreach ($acc as $ym => $base) {
            $bruta = $base * self::TASA_COMISION;
            $previo = $arrastre;
            $disp = $bruta + $arrastre;
            $arrastre = $disp < 0 ? $disp : 0.0;

            if ($ym === $objetivo) {
                return [
                    'bruta'           => $bruta,
                    'arrastre_previo' => $previo,
                    'a_pagar'         => max(0.0, $disp),
                    'arrastre_nuevo'  => $arrastre,
                ];
            }
        }

        // El mes objetivo no tuvo movimiento: comisión bruta 0, pero arrastra el saldo previo.
        return [
            'bruta'           => 0.0,
            'arrastre_previo' => $arrastre,
            'a_pagar'         => 0.0,
            'arrastre_nuevo'  => $arrastre,
        ];
    }

    /**
     * Ventas por mes de los últimos N meses (para el gráfico de evolución).
     * Devuelve ['YYYY-MM' => total] en orden cronológico. Agrupa en PHP para
     * ser portable (SQLite en tests / MySQL en prod).
     */
    public static function porMes(?string $codVended, int $meses = 12): array
    {
        $desde = Carbon::today()->startOfMonth()->subMonths($meses - 1);

        $acc = [];
        for ($i = 0; $i < $meses; $i++) {
            $acc[$desde->copy()->addMonths($i)->format('Y-m')] = 0.0;
        }

        $rows = self::base($codVended)
            ->whereDate('fecha_emis', '>=', $desde->toDateString())
            ->get(['fecha_emis', 'importe', 'signo']);

        foreach ($rows as $r) {
            $m = Carbon::parse($r->fecha_emis)->format('Y-m');
            if (array_key_exists($m, $acc)) {
                $acc[$m] += (float) $r->importe * (int) $r->signo;
            }
        }

        return $acc;
    }

    /** Top productos por monto vendido en el período (FAC). [{cod_articu, nombre, total, cant}] */
    public static function topProductos(?string $codVended, Carbon $desde, Carbon $hasta, int $limite = 8): Collection
    {
        $q = DB::table('venta_lineas as vl')
            ->join('ventas as v', function ($j) {
                $j->on('v.empresa', '=', 'vl.empresa')->on('v.t_comp', '=', 'vl.t_comp')->on('v.n_comp', '=', 'vl.n_comp');
            })
            ->where('v.t_comp', 'FAC')
            ->whereDate('v.fecha_emis', '>=', $desde->toDateString())
            ->whereDate('v.fecha_emis', '<=', $hasta->toDateString());
        if ($codVended !== null) {
            $q->where('v.cod_vended', $codVended);
        }
        $rows = $q->groupBy('vl.cod_articu')
            ->select('vl.cod_articu', DB::raw('SUM(vl.importe) as total'), DB::raw('SUM(vl.cantidad) as cant'))
            ->orderByDesc('total')->limit($limite)->get();

        $nombres = \App\Models\Producto::whereIn('codigo', $rows->pluck('cod_articu'))->pluck('descripcion', 'codigo');

        return $rows->map(fn ($r) => (object) [
            'cod_articu' => $r->cod_articu,
            'nombre'     => $nombres->get($r->cod_articu, $r->cod_articu),
            'total'      => (float) $r->total,
            'cant'       => (float) $r->cant,
        ]);
    }

    /** Top clientes por monto en el período. [{cod_client, razon_social, total}] */
    public static function topClientes(?string $codVended, Carbon $desde, Carbon $hasta, int $limite = 8): Collection
    {
        $rows = self::base($codVended)
            ->whereDate('fecha_emis', '>=', $desde->toDateString())
            ->whereDate('fecha_emis', '<=', $hasta->toDateString())
            ->groupBy('cod_client')
            ->select('cod_client', DB::raw('SUM(importe*signo) as total'))
            ->orderByDesc('total')->limit($limite)->get();

        $nombres = \App\Models\Cliente::whereIn('cod_client', $rows->pluck('cod_client'))->pluck('razon_social', 'cod_client');

        return $rows->map(fn ($r) => (object) [
            'cod_client'   => $r->cod_client,
            'razon_social' => $nombres->get($r->cod_client, 'Cliente ' . $r->cod_client),
            'total'        => (float) $r->total,
        ]);
    }

    /** Ranking de vendedores por monto en el período. [{cod_vended, nombre, total}] */
    public static function rankingVendedores(Carbon $desde, Carbon $hasta): Collection
    {
        $rows = Venta::whereNotNull('cod_vended')->where('cod_vended', '!=', '')
            ->whereDate('fecha_emis', '>=', $desde->toDateString())
            ->whereDate('fecha_emis', '<=', $hasta->toDateString())
            ->groupBy('cod_vended')
            ->select('cod_vended', DB::raw('SUM(importe*signo) as total'))
            ->orderByDesc('total')->get();

        $nombres = \App\Models\User::whereNotNull('cod_vended')->pluck('name', 'cod_vended');

        return $rows->map(fn ($r) => (object) [
            'cod_vended' => $r->cod_vended,
            'nombre'     => $nombres->get($r->cod_vended, 'Vendedor ' . $r->cod_vended),
            'total'      => (float) $r->total,
        ]);
    }

    /** Ventas por categoría (rubro del catálogo) en el período. [{categoria, total, cant}] */
    public static function ventasPorCategoria(?string $codVended, Carbon $desde, Carbon $hasta): Collection
    {
        $rows = DB::table('venta_lineas as vl')
            ->join('ventas as v', function ($j) {
                $j->on('v.empresa', '=', 'vl.empresa')->on('v.t_comp', '=', 'vl.t_comp')->on('v.n_comp', '=', 'vl.n_comp');
            })
            ->leftJoin('productos as p', 'p.codigo', '=', 'vl.cod_articu')
            ->where('v.t_comp', 'FAC')
            ->whereDate('v.fecha_emis', '>=', $desde->toDateString())
            ->whereDate('v.fecha_emis', '<=', $hasta->toDateString())
            ->when($codVended !== null, fn ($q) => $q->where('v.cod_vended', $codVended))
            ->groupBy('p.categoria')
            ->select(DB::raw("COALESCE(p.categoria, 'sin_categoria') as categoria"), DB::raw('SUM(vl.importe) as total'), DB::raw('SUM(vl.cantidad) as cant'))
            ->orderByDesc('total')->get();

        return $rows->map(fn ($r) => (object) ['categoria' => $r->categoria ?: 'sin_categoria', 'total' => (float) $r->total, 'cant' => (float) $r->cant]);
    }

    /**
     * Rentabilidad del período (estimada): por cada renglón vendido con costo
     * cargado, margen = ingreso − (costo_usd × dólar × cantidad). Devuelve los
     * totales y la cobertura (qué parte de la venta tiene costo cargado).
     */
    public static function rentabilidad(?string $codVended, Carbon $desde, Carbon $hasta, int $dolar): array
    {
        $r = DB::table('venta_lineas as vl')
            ->join('ventas as v', function ($j) {
                $j->on('v.empresa', '=', 'vl.empresa')->on('v.t_comp', '=', 'vl.t_comp')->on('v.n_comp', '=', 'vl.n_comp');
            })
            ->join('productos as p', 'p.codigo', '=', 'vl.cod_articu')
            ->where('v.t_comp', 'FAC')
            ->whereNotNull('p.costo_usd')->where('p.costo_usd', '>', 0)
            ->whereDate('v.fecha_emis', '>=', $desde->toDateString())
            ->whereDate('v.fecha_emis', '<=', $hasta->toDateString())
            ->when($codVended !== null, fn ($q) => $q->where('v.cod_vended', $codVended))
            ->selectRaw('SUM(vl.importe) ingreso, SUM(p.costo_usd * ? * vl.cantidad) costo', [$dolar])
            ->first();

        // Venta total con cost-coverage para saber sobre qué porción aplica.
        $totalCon = (float) ($r->ingreso ?? 0);
        $costo = (float) ($r->costo ?? 0);

        return [
            'ingreso_con_costo' => $totalCon,
            'costo'             => $costo,
            'margen'            => $totalCon - $costo,
            'margen_pct'        => $totalCon > 0 ? round(($totalCon - $costo) / $totalCon * 100, 1) : 0,
        ];
    }

    /**
     * Curva ABC (Pareto) de los artículos vendidos en el período: A = hasta el 80%
     * acumulado de la venta, B = 80–95%, C = 95–100%. Devuelve cantidad de artículos
     * y monto por clase. Query liviana (sin nombres).
     */
    public static function curvaABC(?string $codVended, Carbon $desde, Carbon $hasta): array
    {
        $rows = DB::table('venta_lineas as vl')
            ->join('ventas as v', function ($j) {
                $j->on('v.empresa', '=', 'vl.empresa')->on('v.t_comp', '=', 'vl.t_comp')->on('v.n_comp', '=', 'vl.n_comp');
            })
            ->where('v.t_comp', 'FAC')
            ->whereDate('v.fecha_emis', '>=', $desde->toDateString())
            ->whereDate('v.fecha_emis', '<=', $hasta->toDateString())
            ->when($codVended !== null, fn ($q) => $q->where('v.cod_vended', $codVended))
            ->groupBy('vl.cod_articu')
            ->selectRaw('vl.cod_articu, SUM(vl.importe) as total, SUM(vl.cantidad) as cant')
            ->orderByDesc('total')->get();

        $totalGral = $rows->sum('total');
        $clase = ['A' => 0, 'B' => 0, 'C' => 0];
        $monto = ['A' => 0.0, 'B' => 0.0, 'C' => 0.0];
        $items = collect();
        if ($totalGral <= 0) {
            return ['clase' => $clase, 'monto' => $monto, 'total' => 0, 'articulos' => 0, 'items' => $items];
        }

        $acc = 0;
        foreach ($rows as $r) {
            $acc += $r->total;
            $pct = $acc / $totalGral;
            $c = $pct <= 0.80 ? 'A' : ($pct <= 0.95 ? 'B' : 'C');
            $clase[$c]++;
            $monto[$c] += (float) $r->total;
            $items->push((object) ['cod_articu' => $r->cod_articu, 'total' => (float) $r->total, 'cant' => (float) $r->cant, 'clase' => $c]);
        }

        return ['clase' => $clase, 'monto' => $monto, 'total' => (float) $totalGral, 'articulos' => $rows->count(), 'items' => $items];
    }

    /** Estacionalidad: ventas agregadas por mes del año (1–12) en toda la historia. */
    public static function estacionalidad(): array
    {
        $acc = array_fill(1, 12, 0.0);
        Venta::where('t_comp', 'FAC')->get(['fecha_emis', 'importe', 'signo'])
            ->each(function ($v) use (&$acc) {
                $m = (int) Carbon::parse($v->fecha_emis)->month;
                $acc[$m] += (float) $v->importe * (int) $v->signo;
            });
        return $acc;
    }

    /** Clientes que dejaron de comprar (última compra hace más de $dias), por valor histórico. */
    public static function clientesDormidos(?string $codVended, int $dias = 90, int $limite = 20): Collection
    {
        return self::cartera($codVended)
            ->filter(fn ($c) => $c->dias !== null && $c->dias > $dias)
            ->sortByDesc('total')
            ->take($limite)
            ->values();
    }

    /** Artículos publicables que NO se vendieron en los últimos $dias (para liquidar). */
    public static function sinRotacion(int $dias = 90, int $limite = 50): array
    {
        $desde = Carbon::today()->subDays($dias)->toDateString();

        $vendidos = DB::table('venta_lineas as vl')
            ->join('ventas as v', function ($j) {
                $j->on('v.empresa', '=', 'vl.empresa')->on('v.t_comp', '=', 'vl.t_comp')->on('v.n_comp', '=', 'vl.n_comp');
            })
            ->whereDate('v.fecha_emis', '>=', $desde)
            ->distinct()->pluck('vl.cod_articu')->all();

        $q = \App\Models\Producto::publicable()->whereNotIn('codigo', $vendidos);

        return ['total' => $q->count(), 'ejemplos' => (clone $q)->limit($limite)->get(['codigo', 'descripcion'])];
    }

    /** Semáforo de actividad según días desde la última compra. */
    public static function estado(?int $dias): string
    {
        if ($dias === null) {
            return 'dormido';
        }
        if ($dias <= self::DIAS_TIBIO) {
            return 'activo';
        }
        if ($dias <= self::DIAS_DORMIDO) {
            return 'tibio';
        }
        return 'dormido';
    }
}

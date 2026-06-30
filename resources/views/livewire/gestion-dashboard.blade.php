<div class="mx-auto max-w-6xl px-4 py-8">
    @php
        $fmt = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
        $ma = $comparativa['mes_actual']; $man = $comparativa['mes_anterior'];
        $delta = $man['total'] > 0 ? round(($ma['total'] - $man['total']) / $man['total'] * 100) : null;
        $totalMM = max(1, $marcas + $tecnocel);
        $maxEvo = max(1, max($evolucion));
        $maxRank = max(1, $ranking->max('total') ?? 1);
    @endphp

    <h1 class="font-display text-2xl font-bold text-tinta">Dashboard</h1>
    <p class="text-sm text-gray-500">Resumen de la empresa · mes en curso al {{ \Carbon\Carbon::today()->format('d/m/Y') }}</p>

    {{-- KPIs --}}
    <div class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl bg-gradient-to-br from-marca-600 to-marca-700 text-white p-4">
            <p class="text-[11px] uppercase tracking-wide text-marca-100">Vendido este mes</p>
            <p class="mt-1 text-2xl font-bold">{{ $fmt($ma['total']) }}</p>
            @if (! is_null($delta))
                <p class="mt-1 text-xs {{ $delta >= 0 ? 'text-lima-300' : 'text-red-300' }}">{{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% vs mes anterior</p>
            @endif
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Facturas del mes</p>
            <p class="mt-1 text-2xl font-bold text-tinta">{{ $ma['facturas'] }}</p>
            <p class="mt-1 text-xs text-gray-400">Ticket prom. {{ $fmt($ma['ticket']) }}</p>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Marcas (con factura)</p>
            <p class="mt-1 text-xl font-bold text-tinta">{{ $fmt($marcas) }}</p>
            <div class="mt-1 h-1.5 rounded-full bg-gray-100 overflow-hidden"><div class="h-full bg-marca-500" style="width: {{ round($marcas / $totalMM * 100) }}%"></div></div>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Tecnocel (sin factura)</p>
            <p class="mt-1 text-xl font-bold text-tinta">{{ $fmt($tecnocel) }}</p>
            <div class="mt-1 h-1.5 rounded-full bg-gray-100 overflow-hidden"><div class="h-full bg-lima-500" style="width: {{ round($tecnocel / $totalMM * 100) }}%"></div></div>
        </div>
    </div>

    {{-- Evolución --}}
    <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
        <h2 class="font-bold text-tinta text-sm mb-3">📈 Evolución de ventas (12 meses)</h2>
        <div class="flex items-end gap-1 h-32">
            @foreach ($evolucion as $mes => $monto)
                <div class="flex-1 flex flex-col items-center justify-end h-full group">
                    <span class="text-[9px] text-gray-400 mb-0.5 opacity-0 group-hover:opacity-100 transition">${{ number_format($monto / 1000, 0, ',', '.') }}k</span>
                    <div class="w-full rounded-t bg-marca-500 hover:bg-marca-600 transition" style="height: {{ max(2, round($monto / $maxEvo * 100)) }}%" title="{{ $mes }}: {{ $fmt($monto) }}"></div>
                    <span class="text-[8px] text-gray-400 mt-1">{{ \Carbon\Carbon::parse($mes.'-01')->isoFormat('MMM') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-4 grid md:grid-cols-3 gap-3">
        {{-- Ranking vendedores --}}
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">🏅 Vendedores (mes)</h2>
            <ul class="space-y-2">
                @forelse ($ranking as $v)
                    <li>
                        <div class="flex justify-between text-sm"><span class="text-gray-700">{{ $v->nombre }}</span><span class="font-semibold text-tinta">{{ $fmt($v->total) }}</span></div>
                        <div class="mt-1 h-1.5 rounded-full bg-gray-100 overflow-hidden"><div class="h-full bg-marca-500" style="width: {{ round(max(0,$v->total) / $maxRank * 100) }}%"></div></div>
                    </li>
                @empty
                    <li class="text-sm text-gray-400">Sin ventas este mes.</li>
                @endforelse
            </ul>
        </div>
        {{-- Top clientes --}}
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">👑 Top clientes (mes)</h2>
            <ul class="divide-y divide-gray-50">
                @forelse ($topClientes as $c)
                    <li class="flex justify-between py-1.5 text-sm"><span class="truncate text-gray-700">{{ \Illuminate\Support\Str::title($c->razon_social) }}</span><span class="font-semibold text-tinta shrink-0 ml-2">{{ $fmt($c->total) }}</span></li>
                @empty
                    <li class="py-2 text-sm text-gray-400">Sin datos.</li>
                @endforelse
            </ul>
        </div>
        {{-- Top productos --}}
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">📦 Top productos (mes)</h2>
            <ul class="divide-y divide-gray-50">
                @forelse ($topProductos as $p)
                    <li class="flex justify-between py-1.5 text-sm"><span class="truncate text-gray-700">{{ $p->nombre }}</span><span class="font-semibold text-tinta shrink-0 ml-2">{{ $fmt($p->total) }}</span></li>
                @empty
                    <li class="py-2 text-sm text-gray-400">Sin datos.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

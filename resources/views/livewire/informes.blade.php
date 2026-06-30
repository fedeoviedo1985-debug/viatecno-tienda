<div class="mx-auto max-w-6xl px-4 py-8">
    @php
        $fmt = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
        $delta = $resumenPrev['total'] > 0 ? round(($resumen['total'] - $resumenPrev['total']) / $resumenPrev['total'] * 100) : null;
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Informes</h1>
            <p class="text-sm text-gray-500">Ventas, rankings y rentabilidad por período.</p>
        </div>
        <a href="{{ route('gestion.informe.excel', ['desde' => $desde, 'hasta' => $hasta]) }}"
           class="inline-flex items-center gap-1.5 rounded-xl bg-tinta hover:bg-tinta/90 text-white font-bold px-4 py-2 text-sm transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
            Exportar a Excel
        </a>
    </div>

    {{-- Selector de período --}}
    <div class="mt-4 flex flex-wrap items-end gap-2">
        <div>
            <label class="block text-[11px] uppercase tracking-wide text-gray-400 mb-1">Desde</label>
            <input type="date" wire:model.live="desde" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-wide text-gray-400 mb-1">Hasta</label>
            <input type="date" wire:model.live="hasta" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
        </div>
        <div class="flex gap-1">
            <button wire:click="rango('mes')" class="rounded-lg border-2 border-gray-200 px-3 py-2 text-xs font-semibold hover:border-marca-400">Este mes</button>
            <button wire:click="rango('mes_pasado')" class="rounded-lg border-2 border-gray-200 px-3 py-2 text-xs font-semibold hover:border-marca-400">Mes pasado</button>
            <button wire:click="rango('30')" class="rounded-lg border-2 border-gray-200 px-3 py-2 text-xs font-semibold hover:border-marca-400">30 días</button>
            <button wire:click="rango('anio')" class="rounded-lg border-2 border-gray-200 px-3 py-2 text-xs font-semibold hover:border-marca-400">Año</button>
        </div>
    </div>

    <div wire:loading.delay class="mt-2 text-xs text-marca-600">Calculando…</div>

    {{-- KPIs --}}
    <div class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl bg-gradient-to-br from-marca-600 to-marca-700 text-white p-4">
            <p class="text-[11px] uppercase tracking-wide text-marca-100">Vendido en el período</p>
            <p class="mt-1 text-2xl font-bold">{{ $fmt($resumen['total']) }}</p>
            @if (! is_null($delta))<p class="mt-1 text-xs {{ $delta >= 0 ? 'text-lima-300' : 'text-red-300' }}">{{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% vs período anterior</p>@endif
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Facturas</p>
            <p class="mt-1 text-2xl font-bold text-tinta">{{ $resumen['facturas'] }}</p>
            <p class="mt-1 text-xs text-gray-400">Ticket prom. {{ $fmt($resumen['ticket']) }}</p>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Rentabilidad estimada</p>
            <p class="mt-1 text-2xl font-bold text-tinta">{{ $rentabilidad['margen'] > 0 ? $fmt($rentabilidad['margen']) : '—' }}</p>
            <p class="mt-1 text-xs text-gray-400">{{ $rentabilidad['ingreso_con_costo'] > 0 ? $rentabilidad['margen_pct'].'% de margen' : 'cargá costos' }}</p>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Días</p>
            <p class="mt-1 text-2xl font-bold text-tinta">{{ $dias }}</p>
            <p class="mt-1 text-xs text-gray-400">del período</p>
        </div>
    </div>

    @if ($rentabilidad['ingreso_con_costo'] <= 0)
        <p class="mt-3 rounded-xl bg-amber-50 text-amber-800 text-xs px-3 py-2 ring-1 ring-amber-200">
            La <strong>rentabilidad</strong> se calcula sobre los productos que tengan el costo cargado (en Productos → Costo USD).
            El costo de Tango no aplica al catálogo, así que se carga desde la web (tu Calculadora de Importación).
        </p>
    @endif

    <div class="mt-4 grid md:grid-cols-2 gap-3">
        {{-- Top artículos --}}
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">📦 Artículos más vendidos</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-50">
                    @forelse ($topProductos as $p)
                        <tr><td class="py-1.5 text-gray-700 truncate">{{ $p->nombre }}</td>
                            <td class="py-1.5 text-right text-gray-400 text-xs whitespace-nowrap">{{ number_format($p->cant, 0, ',', '.') }} u.</td>
                            <td class="py-1.5 text-right font-semibold text-tinta whitespace-nowrap pl-3">{{ $fmt($p->total) }}</td></tr>
                    @empty
                        <tr><td class="py-3 text-gray-400">Sin ventas en el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Top clientes --}}
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">👑 Clientes que más compraron</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-50">
                    @forelse ($topClientes as $c)
                        <tr><td class="py-1.5 text-gray-700 truncate">{{ \Illuminate\Support\Str::title($c->razon_social) }}</td>
                            <td class="py-1.5 text-right font-semibold text-tinta whitespace-nowrap pl-3">{{ $fmt($c->total) }}</td></tr>
                    @empty
                        <tr><td class="py-3 text-gray-400">Sin datos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Ranking vendedores --}}
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">🏅 Vendedores</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-50">
                    @forelse ($ranking as $v)
                        <tr><td class="py-1.5 text-gray-700">{{ $v->nombre }}</td>
                            <td class="py-1.5 text-right font-semibold text-tinta whitespace-nowrap pl-3">{{ $fmt($v->total) }}</td></tr>
                    @empty
                        <tr><td class="py-3 text-gray-400">Sin datos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Por categoría --}}
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">🗂️ Ventas por categoría</h2>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-50">
                    @forelse ($categorias as $cat)
                        <tr><td class="py-1.5 text-gray-700 capitalize">{{ str_replace('_', ' ', $cat->categoria) }}</td>
                            <td class="py-1.5 text-right font-semibold text-tinta whitespace-nowrap pl-3">{{ $fmt($cat->total) }}</td></tr>
                    @empty
                        <tr><td class="py-3 text-gray-400">Sin datos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

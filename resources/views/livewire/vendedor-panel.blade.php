<div class="mx-auto max-w-6xl px-4 py-8">
    @php
        $ma = $comparativa['mes_actual']; $man = $comparativa['mes_anterior'];
        $delta = $man['total'] > 0 ? round(($ma['total'] - $man['total']) / $man['total'] * 100) : null;
        $fmt = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
        $colorEstado = ['activo' => 'bg-lima-500', 'tibio' => 'bg-amber-400', 'dormido' => 'bg-red-500'];
        $labelEstado = ['activo' => 'Activo', 'tibio' => 'Tibio', 'dormido' => 'Dormido'];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">{{ $esVendedor ? 'Mis ventas' : 'Ventas (todos los vendedores)' }}</h1>
            <p class="text-sm text-gray-500">Datos reales de Tango · mes en curso al {{ \Carbon\Carbon::today()->format('d/m/Y') }}</p>
        </div>
    </div>

    {{-- KPIs del mes --}}
    <div class="mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl bg-gradient-to-br from-marca-600 to-marca-700 text-white p-4">
            <p class="text-[11px] uppercase tracking-wide text-marca-100">Vendido este mes</p>
            <p class="mt-1 text-2xl font-bold">{{ $fmt($ma['total']) }}</p>
            @if (! is_null($delta))
                <p class="mt-1 text-xs {{ $delta >= 0 ? 'text-lima-300' : 'text-red-300' }}">
                    {{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% vs mes anterior ({{ $fmt($man['total']) }})
                </p>
            @else
                <p class="mt-1 text-xs text-marca-200">Sin comparación previa</p>
            @endif
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Facturas del mes</p>
            <p class="mt-1 text-2xl font-bold text-tinta">{{ $ma['facturas'] }}</p>
            <p class="mt-1 text-xs text-gray-400">Ticket prom. {{ $fmt($ma['ticket']) }}</p>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Compraron este mes</p>
            <p class="mt-1 text-2xl font-bold text-tinta">{{ $stats['compraron_mes'] }}<span class="text-sm font-normal text-gray-400">/{{ $stats['clientes'] }}</span></p>
            <p class="mt-1 text-xs text-gray-400">clientes de tu cartera</p>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Actividad</p>
            <p class="mt-1 text-sm font-semibold">
                <span class="text-lima-600">🟢 {{ $stats['activos'] }}</span> ·
                <span class="text-amber-500">🟡 {{ $stats['tibios'] }}</span> ·
                <span class="text-red-600">🔴 {{ $stats['dormidos'] }}</span>
            </p>
            <p class="mt-1 text-xs text-gray-400">activos / tibios / dormidos</p>
        </div>
    </div>

    {{-- Evolución de ventas (últimos 12 meses) --}}
    @php($maxEvo = max(1, max($evolucion)))
    <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
        <h2 class="font-bold text-tinta text-sm mb-3">📈 Evolución de ventas (12 meses)</h2>
        <div class="flex items-end gap-1 h-32">
            @foreach ($evolucion as $mes => $monto)
                <div class="flex-1 flex flex-col items-center justify-end h-full group">
                    <span class="text-[9px] text-gray-400 mb-0.5 opacity-0 group-hover:opacity-100 transition">${{ number_format($monto / 1000, 0, ',', '.') }}k</span>
                    <div class="w-full rounded-t bg-marca-500 hover:bg-marca-600 transition" style="height: {{ max(2, round($monto / $maxEvo * 100)) }}%" title="{{ $mes }}: ${{ number_format($monto, 0, ',', '.') }}"></div>
                    <span class="text-[8px] text-gray-400 mt-1">{{ \Carbon\Carbon::parse($mes.'-01')->isoFormat('MMM') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Top compradores + Para reactivar --}}
    <div class="mt-4 grid md:grid-cols-2 gap-3">
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4" x-data="{ exp: false }">
            <h2 class="font-bold text-tinta text-sm">🏆 Top compradores (histórico)</h2>
            <ul class="mt-2 divide-y divide-gray-50">
                @forelse ($top as $i => $c)
                    <li @if ($i >= 5) x-show="exp" style="display:none" @endif class="flex items-center justify-between py-1.5 text-sm">
                        <span class="truncate text-gray-700"><span class="text-gray-400 tabular-nums">{{ $i + 1 }}.</span> {{ \Illuminate\Support\Str::title($c->razon_social) }}</span>
                        <span class="font-semibold text-tinta shrink-0 ml-2">{{ $fmt($c->total) }}</span>
                    </li>
                @empty
                    <li class="py-2 text-sm text-gray-400">Sin datos.</li>
                @endforelse
            </ul>
            @if ($top->count() > 5)
                <button type="button" @click="exp = !exp" class="mt-2 text-xs font-semibold text-marca-700 hover:underline">
                    <span x-text="exp ? 'Ver menos ▴' : 'Ver más ({{ $top->count() - 5 }}) ▾'">Ver más ({{ $top->count() - 5 }}) ▾</span>
                </button>
            @endif
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm">📞 Para reactivar (dormidos valiosos)</h2>
            <ul class="mt-2 divide-y divide-gray-50">
                @forelse ($reactivar as $c)
                    <li class="flex items-center justify-between py-1.5 text-sm">
                        <span class="truncate text-gray-700">{{ \Illuminate\Support\Str::title($c->razon_social) }}
                            <span class="text-xs text-red-500">· hace {{ $c->dias }}d</span>
                        </span>
                        <span class="font-semibold text-tinta shrink-0 ml-2">{{ $fmt($c->total) }}</span>
                    </li>
                @empty
                    <li class="py-2 text-sm text-gray-400">No hay clientes dormidos. 👏</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- Clientes con saldo pendiente (cobranza) — pesos y dólares --}}
    @include('partials.lista-saldos', ['items' => $deudores, 'titulo' => 'Clientes con saldo pendiente', 'emoji' => '💳', 'tono' => 'deuda', 'simbolo' => '$', 'decimales' => 0, 'toggleProp' => 'verDeudores', 'expandido' => $verDeudores])
    @include('partials.lista-saldos', ['items' => $deudoresUsd, 'titulo' => 'Clientes con saldo pendiente', 'emoji' => '💵', 'tono' => 'deuda', 'simbolo' => 'US$', 'decimales' => 2, 'toggleProp' => 'verDeudoresUsd', 'expandido' => $verDeudoresUsd])

    {{-- Clientes con saldo a favor (crédito) — pesos y dólares --}}
    @include('partials.lista-saldos', ['items' => $acreedores, 'titulo' => 'Clientes con saldo a favor', 'emoji' => '🟢', 'tono' => 'favor', 'simbolo' => '$', 'decimales' => 0, 'toggleProp' => 'verAcreedores', 'expandido' => $verAcreedores])
    @include('partials.lista-saldos', ['items' => $acreedoresUsd, 'titulo' => 'Clientes con saldo a favor', 'emoji' => '💵', 'tono' => 'favor', 'simbolo' => 'US$', 'decimales' => 2, 'toggleProp' => 'verAcreedoresUsd', 'expandido' => $verAcreedoresUsd])

    {{-- Cartera --}}
    <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-b border-gray-100">
            <h2 class="font-bold text-tinta">Mi cartera <span class="text-sm font-normal text-gray-400">({{ $totalFiltrada }})</span></h2>
            <div class="flex items-center gap-2">
                <input type="search" wire:model.live.debounce.400ms="busqueda" placeholder="Buscar cliente…"
                    class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400 w-52">
                <select wire:model.live="filtroEstado" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                    <option value="">Todos</option>
                    <option value="activo">🟢 Activos</option>
                    <option value="tibio">🟡 Tibios</option>
                    <option value="dormido">🔴 Dormidos</option>
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="text-left font-semibold px-4 py-2">Cliente</th>
                        <th class="text-left font-semibold px-4 py-2">Localidad</th>
                        <th class="text-left font-semibold px-4 py-2">Última compra</th>
                        <th class="text-right font-semibold px-4 py-2">Compras</th>
                        <th class="text-right font-semibold px-4 py-2">Total histórico</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($cartera as $c)
                        <tr wire:key="cli-{{ $c->cod_client }}" wire:click="verCliente('{{ $c->cod_client }}')"
                            class="hover:bg-marca-50/50 cursor-pointer">
                            <td class="px-4 py-2">
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $colorEstado[$c->estado] }}" title="{{ $labelEstado[$c->estado] }}"></span>
                                    <span class="font-semibold text-tinta">{{ \Illuminate\Support\Str::title($c->razon_social) }}</span>
                                    <span class="text-[11px] text-gray-400 font-mono">{{ $c->cod_client }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-2 text-gray-500">{{ $c->localidad ?: '—' }}</td>
                            <td class="px-4 py-2 text-gray-600">
                                @if ($c->ultima)
                                    {{ $c->ultima->format('d/m/Y') }}
                                    <span class="text-xs {{ $c->estado === 'dormido' ? 'text-red-500' : 'text-gray-400' }}">· hace {{ $c->dias }}d</span>
                                @else — @endif
                            </td>
                            <td class="px-4 py-2 text-right text-gray-600">{{ $c->compras }}</td>
                            <td class="px-4 py-2 text-right font-semibold text-tinta">{{ $fmt($c->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">Sin clientes para mostrar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($paginas > 1)
            <div class="flex items-center justify-between p-4 border-t border-gray-100 text-sm">
                <button wire:click="irPagina({{ $pagina - 1 }})" @disabled($pagina <= 1)
                    class="rounded-lg border-2 border-gray-200 px-3 py-1.5 font-semibold disabled:opacity-40">« Anterior</button>
                <span class="text-gray-500">Página {{ $pagina }} de {{ $paginas }}</span>
                <button wire:click="irPagina({{ $pagina + 1 }})" @disabled($pagina >= $paginas)
                    class="rounded-lg border-2 border-gray-200 px-3 py-1.5 font-semibold disabled:opacity-40">Siguiente »</button>
            </div>
        @endif
        <p class="px-4 pb-3 text-[11px] text-gray-400">Tocá un cliente para ver su ficha (pedidos e historial de compras).</p>
    </div>

    {{-- Ficha de cliente --}}
    @if ($ficha)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrarCliente" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100 sticky top-0 bg-white">
                    <div>
                        <h3 class="font-bold text-tinta">{{ $ficha['cliente'] ? \Illuminate\Support\Str::title($ficha['cliente']->razon_social) : 'Cliente '.$ficha['cod'] }}</h3>
                        <p class="text-xs text-gray-400">N° {{ $ficha['cod'] }}@if ($ficha['cliente']?->localidad) · {{ $ficha['cliente']->localidad }}@endif</p>
                        <a href="{{ route('gestion.cuenta', $ficha['cod']) }}" target="_blank" class="inline-block mt-1 text-xs font-bold text-marca-600 hover:underline">Ver cuenta corriente →</a>
                    </div>
                    <button wire:click="cerrarCliente" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>

                {{-- Pedidos web --}}
                <div class="p-4">
                    <h4 class="text-sm font-bold text-tinta mb-2">Pedidos web</h4>
                    @forelse ($ficha['pedidos'] as $p)
                        <div wire:key="fp-{{ $p->id }}" class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-gray-50 text-sm">
                            <div>
                                <span class="font-semibold text-tinta">{{ $p->numero }}</span>
                                <span class="text-xs text-gray-400">· {{ $p->created_at?->format('d/m/Y') }} · {{ $p->lineas_count }} ít. · ${{ number_format($p->total, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-marca-50 text-marca-700 text-[11px] font-bold px-2.5 py-0.5">{{ $estados[$p->estado] ?? $p->estado }}</span>
                                <a href="{{ route('gestion.pedido.excel', $p) }}" class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-2.5 py-1 text-[11px]">Excel</a>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">Este cliente todavía no hizo pedidos por la web.</p>
                    @endforelse
                </div>

                {{-- Lo que más compra (para sugerir / upsell) --}}
                @if ($ficha['habituales']->isNotEmpty())
                    <div class="p-4 border-t border-gray-100">
                        <h4 class="text-sm font-bold text-tinta mb-2">Lo que más compra</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($ficha['habituales'] as $h)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">
                                    {{ $h->nombreComercial() }}
                                    <span class="font-bold text-marca-600">{{ $h->habitual_veces }}×</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Historial de compras (Tango) --}}
                <div class="p-4 border-t border-gray-100">
                    <h4 class="text-sm font-bold text-tinta mb-2">Historial de compras
                        <span class="text-xs font-normal text-gray-400">({{ $ficha['historial_total'] }} comprobantes@if ($ficha['historial_total'] > 100), mostrando los 100 más recientes@endif)</span>
                    </h4>
                    @forelse ($ficha['historial'] as $v)
                        <div wire:key="fv-{{ $v->id }}" class="flex items-center justify-between gap-2 py-1.5 border-b border-gray-50 text-sm">
                            <div class="flex items-center gap-2">
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $v->t_comp === 'N/C' ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500' }}">{{ $v->t_comp }}</span>
                                <span class="font-mono text-xs text-gray-500">{{ $v->n_comp }}</span>
                                <span class="text-[10px] uppercase text-gray-300">{{ $v->empresa }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-xs text-gray-400">{{ $v->fecha_emis?->format('d/m/Y') }}</span>
                                <span class="font-semibold text-tinta w-24 text-right">${{ number_format($v->importe * $v->signo, 0, ',', '.') }}</span>
                                <a href="{{ route('gestion.comprobante.pdf', $v) }}" target="_blank"
                                   class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-2 py-1 text-[10px]"
                                   title="{{ $v->empresa === 'tecnocel' ? 'Descargar remito' : 'Descargar factura' }}">PDF</a>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">Sin compras registradas en Tango.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>

<div class="mx-auto max-w-6xl px-4 py-8">
    @php
        $fmt = fn ($n) => '$' . number_format((float) $n, 0, ',', '.');
        $maxEst = max(1, max($estacionalidad));
        $meses = [1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
        $ic = ['ok'=>'bg-lima-50 text-lima-800 ring-lima-200','alerta'=>'bg-amber-50 text-amber-800 ring-amber-200','info'=>'bg-marca-50 text-marca-800 ring-marca-100'];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Análisis</h1>
            <p class="text-sm text-gray-500">Curva ABC, estacionalidad, churn y oportunidades.</p>
        </div>
        <div class="flex items-end gap-2">
            <div><label class="block text-[11px] uppercase tracking-wide text-gray-400 mb-1">Desde</label>
                <input type="date" wire:model.live="desde" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400"></div>
            <div><label class="block text-[11px] uppercase tracking-wide text-gray-400 mb-1">Hasta</label>
                <input type="date" wire:model.live="hasta" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400"></div>
            <div><label class="block text-[11px] uppercase tracking-wide text-gray-400 mb-1">Inactividad</label>
                <select wire:model.live="diasInactividad" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                    <option value="30">30 días</option><option value="60">60 días</option><option value="90">90 días</option><option value="180">180 días</option>
                </select></div>
        </div>
    </div>

    <div wire:loading.delay class="mt-2 text-xs text-marca-600">Analizando…</div>

    {{-- Insights --}}
    @if (count($insights))
        <div class="mt-4 grid sm:grid-cols-2 gap-2">
            @foreach ($insights as [$tipo, $texto])
                <div class="rounded-xl ring-1 px-3 py-2.5 text-sm {{ $ic[$tipo] }}">
                    {{ $tipo === 'ok' ? '📈' : ($tipo === 'alerta' ? '⚠️' : '💡') }} {{ $texto }}
                </div>
            @endforeach
        </div>
    @endif

    {{-- Curva ABC (explicada) --}}
    @php
        $artic = max(1, $abc['articulos']);
        $totMonto = max(1, $abc['total']);
        $pctArt = fn ($c) => round($abc['clase'][$c] / $artic * 100);
        $pctMonto = fn ($c) => round($abc['monto'][$c] / $totMonto * 100);
        $detalleABC = [
            'A' => ['bg-marca-600', 'Los que más venden', 'No pueden faltar nunca: priorizá su stock.'],
            'B' => ['bg-marca-300', 'Importancia media', 'Acompañan; reponé con criterio.'],
            'C' => ['bg-gray-300', 'Cola larga', 'Muchos productos que venden poco; revisá cuáles conviene tener.'],
        ];
    @endphp
    <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-5">
        <div class="flex items-baseline gap-2 flex-wrap">
            <h2 class="font-bold text-tinta">📊 Curva ABC</h2>
            <span class="text-sm text-gray-500">— ¿qué productos sostienen tu facturación? (regla 80/20)</span>
        </div>
        <p class="text-xs text-gray-500 mt-1">
            Ordena los <strong>{{ number_format($abc['articulos'], 0, ',', '.') }} artículos vendidos</strong> por cuánto facturan y los agrupa:
            unos pocos (<strong>A</strong>) hacen la mayor parte de la plata; muchos (<strong>C</strong>) aportan poco.
        </p>

        {{-- Barra apilada por facturación --}}
        <div class="mt-3 flex h-3 rounded-full overflow-hidden ring-1 ring-gray-100">
            @foreach (['A','B','C'] as $c)
                <div class="{{ $detalleABC[$c][0] }}" style="width: {{ max(1, $pctMonto($c)) }}%" title="Clase {{ $c }}: {{ $pctMonto($c) }}% de la venta"></div>
            @endforeach
        </div>

        <div class="mt-3 grid sm:grid-cols-3 gap-3">
            @foreach (['A','B','C'] as $c)
                <div class="rounded-xl bg-gray-50 p-3">
                    <div class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded {{ $detalleABC[$c][0] }}"></span>
                        <strong class="text-tinta">Clase {{ $c }}</strong>
                        <span class="text-xs text-gray-400">{{ $detalleABC[$c][1] }}</span>
                    </div>
                    <p class="mt-1.5 text-sm">
                        <strong class="text-tinta">{{ $abc['clase'][$c] }} artículos</strong>
                        <span class="text-gray-400">({{ $pctArt($c) }}% del total)</span>
                    </p>
                    <p class="text-sm text-marca-700 font-semibold">{{ $pctMonto($c) }}% de la venta · {{ $fmt($abc['monto'][$c]) }}</p>
                    <p class="mt-1 text-[11px] text-gray-400">{{ $detalleABC[$c][2] }}</p>
                    @if ($abc['clase'][$c] > 0)
                        <button wire:click="verClase('{{ $c }}')" class="mt-2 text-xs font-bold text-marca-600 hover:underline">Ver los {{ $abc['clase'][$c] }} artículos →</button>
                    @endif
                </div>
            @endforeach
        </div>
        @if ($abc['clase']['A'] > 0)
            <p class="mt-3 text-xs text-marca-800 bg-marca-50 ring-1 ring-marca-100 rounded-lg px-3 py-2">
                💡 Solo <strong>{{ $abc['clase']['A'] }} artículos ({{ $pctArt('A') }}%)</strong> generan el <strong>80%</strong> de tu facturación.
            </p>
        @endif
    </div>

    {{-- Estacionalidad + Actividad web --}}
    <div class="mt-3 grid md:grid-cols-2 gap-3">
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-3">📅 Estacionalidad <span class="font-normal text-gray-400 text-xs">— en qué meses se vende más (histórico)</span></h2>
            <div class="flex items-end gap-1 h-28">
                @foreach ($estacionalidad as $m => $monto)
                    <div class="flex-1 flex flex-col items-center justify-end h-full group">
                        <div class="w-full rounded-t bg-lima-500 hover:bg-lima-600 transition" style="height: {{ max(2, round($monto / $maxEst * 100)) }}%" title="{{ $meses[$m] }}: {{ $fmt($monto) }}"></div>
                        <span class="text-[8px] text-gray-400 mt-1">{{ $meses[$m] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <h2 class="font-bold text-tinta text-sm mb-2">🌐 Actividad web <span class="font-normal text-gray-400 text-xs">(período)</span></h2>
            <div class="flex gap-4 mb-2 text-sm">
                <span><strong class="text-tinta">{{ $actividad['logins'] }}</strong> <span class="text-gray-400">ingresos</span></span>
                <span><strong class="text-tinta">{{ $actividad['clientes_activos'] }}</strong> <span class="text-gray-400">clientes activos</span></span>
            </div>
            <p class="text-[11px] uppercase tracking-wide text-gray-400 mt-2">Más buscado</p>
            <div class="flex flex-wrap gap-1.5 mt-1">
                @forelse ($actividad['busquedas'] as $b)
                    <span class="rounded-full bg-marca-50 text-marca-700 px-2.5 py-0.5 text-[11px]">{{ $b->detalle }} <span class="text-marca-400">{{ $b->veces }}</span></span>
                @empty
                    <span class="text-xs text-gray-400">Sin búsquedas registradas.</span>
                @endforelse
            </div>
            <p class="text-[11px] uppercase tracking-wide text-gray-400 mt-3">Más agregado al carrito</p>
            <div class="flex flex-wrap gap-1.5 mt-1">
                @forelse ($actividad['agregados'] as $a)
                    <span class="rounded-full bg-lima-50 text-lima-800 px-2.5 py-0.5 text-[11px]">{{ $a->detalle }} <span class="text-lima-500">{{ $a->veces }}</span></span>
                @empty
                    <span class="text-xs text-gray-400">Sin datos.</span>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Clientes que dejaron de comprar (a lo ancho) --}}
    <div class="mt-3 rounded-2xl bg-white ring-1 ring-gray-100 overflow-hidden">
        <div class="p-4 pb-2">
            <h2 class="font-bold text-tinta text-sm">📞 Dejaron de comprar <span class="font-normal text-gray-400 text-xs">— sin comprar hace +{{ $diasInactividad }} días, ordenados por lo que solían gastar</span></h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                    <tr>
                        <th class="text-left font-semibold px-4 py-2">Cliente</th>
                        <th class="text-left font-semibold px-4 py-2">Localidad</th>
                        <th class="text-left font-semibold px-4 py-2">Última compra</th>
                        <th class="text-right font-semibold px-4 py-2">Total histórico</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($dormidos as $c)
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-4 py-2 font-semibold text-tinta">{{ \Illuminate\Support\Str::title($c->razon_social) }} <span class="font-mono text-[11px] text-gray-400">{{ $c->cod_client }}</span></td>
                            <td class="px-4 py-2 text-gray-500">{{ $c->localidad ?: '—' }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ $c->ultima?->format('d/m/Y') }} <span class="text-xs text-red-500">· hace {{ $c->dias }}d</span></td>
                            <td class="px-4 py-2 text-right font-semibold text-tinta">{{ $fmt($c->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Ningún cliente dejó de comprar en este umbral. 👏</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Sin rotación --}}
    <div class="mt-3 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
        <div class="flex items-baseline gap-2">
            <h2 class="font-bold text-tinta text-sm">🐌 Sin rotación</h2>
            <span class="text-xs text-gray-400">— publicados que no se venden hace +{{ $diasInactividad }} días (a liquidar)</span>
        </div>
        <p class="mt-1 text-3xl font-bold text-tinta">{{ $sinRotacion['total'] }}<span class="text-base font-normal text-gray-400"> artículos</span></p>
        <div class="flex flex-wrap gap-1.5 mt-2">
            @foreach ($sinRotacion['ejemplos'] as $p)
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] text-gray-600">{{ $p->descripcion }} <span class="font-mono text-gray-400">{{ $p->codigo }}</span></span>
            @endforeach
            @if ($sinRotacion['total'] > $sinRotacion['ejemplos']->count())
                <span class="rounded-full bg-gray-50 px-2.5 py-0.5 text-[11px] text-gray-400">+{{ $sinRotacion['total'] - $sinRotacion['ejemplos']->count() }} más</span>
            @endif
        </div>
    </div>

    {{-- Drill-down: artículos de la clase ABC --}}
    @if ($drill)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrarClase" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl max-h-[90vh] flex flex-col">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <div>
                        <h3 class="font-bold text-tinta">Artículos de la Clase {{ $drill['clase'] }}</h3>
                        <p class="text-xs text-gray-400">{{ $drill['total'] }} artículos{{ $drill['total'] > 300 ? ' · mostrando los 300 de mayor venta' : '' }}</p>
                    </div>
                    <button wire:click="cerrarClase" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="overflow-y-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase sticky top-0">
                            <tr>
                                <th class="text-left font-semibold px-4 py-2">#</th>
                                <th class="text-left font-semibold px-4 py-2">Artículo</th>
                                <th class="text-right font-semibold px-4 py-2">Unid.</th>
                                <th class="text-right font-semibold px-4 py-2">Vendido</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($drill['articulos'] as $i => $a)
                                <tr class="hover:bg-gray-50/50">
                                    <td class="px-4 py-2 text-gray-400 text-xs">{{ $i + 1 }}</td>
                                    <td class="px-4 py-2 text-tinta">{{ $a->nombre }} <span class="font-mono text-[11px] text-gray-400">{{ $a->cod }}</span></td>
                                    <td class="px-4 py-2 text-right text-gray-500">{{ number_format($a->cant, 0, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right font-semibold text-tinta">${{ number_format($a->monto, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

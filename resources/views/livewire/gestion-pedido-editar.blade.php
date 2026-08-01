<div class="mx-auto max-w-5xl px-4 py-8 pb-28">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('gestion.pedidos') }}" wire:navigate class="text-sm text-marca-600 hover:underline">← Volver a pedidos</a>
            <h1 class="font-display text-2xl font-bold text-tinta">Editar y armar · {{ $pedido->numero }}</h1>
            <p class="text-sm text-gray-500">{{ \Illuminate\Support\Str::title($pedido->razon_social) }} (N° {{ $pedido->cod_client }}) · dólar congelado ${{ number_format($pedido->dolar, 0, ',', '.') }}</p>
        </div>
        <span class="rounded-full bg-marca-50 text-marca-700 text-xs font-bold px-3 py-1">{{ $pedido->estadoLabel() }}</span>
    </div>

    {{-- Quitar IVA (solo afecta la parte Tecnocel) --}}
    <div class="mt-5 flex flex-wrap items-center gap-3 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
        <div>
            <label class="block text-sm font-semibold text-tinta">IVA en la parte SIN factura (Tecnocel)</label>
            <p class="text-xs text-gray-400">Por defecto, igual que Marcas. La parte con factura (Marcas) siempre va con IVA incluido.</p>
        </div>
        <select wire:model.live="ivaQuitado" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
            <option value="">Igual que Marcas (no quitar)</option>
            <option value="10.5">Quitar 10,5% (neto)</option>
            <option value="21">Quitar 21% (neto)</option>
            <option value="custom">Otro % (a convenir)…</option>
        </select>
        @if ($ivaQuitado === 'custom')
            <div class="flex items-center gap-1">
                <input type="number" step="0.01" min="0" max="100" wire:model.live="ivaCustom"
                       placeholder="ej: 5"
                       class="w-24 rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                <span class="text-sm text-gray-500">%</span>
            </div>
        @endif
    </div>

    {{-- Agregar producto — la preview FLOTA por encima de la página (overlay), no empuja el contenido --}}
    <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-4 relative z-30">
        <label class="block text-sm font-semibold text-tinta mb-1">Agregar un artículo</label>
        <div class="relative">
            <input type="text" autocomplete="off" wire:model.live.debounce.300ms="buscar"
                   placeholder="Escribí código o modelo… ej: A06"
                   class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 pr-10 text-sm outline-none focus:border-marca-400">
            <div wire:loading wire:target="buscar" class="absolute right-3 top-1/2 -translate-y-1/2">
                <svg class="animate-spin h-5 w-5 text-marca-500" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.4 0 0 5.4 0 12h4z"/></svg>
            </div>

            {{-- Dropdown flotante de resultados --}}
            @if ($this->resultados->isNotEmpty())
                <div class="absolute left-0 right-0 top-full mt-1 z-50 max-h-80 overflow-y-auto rounded-xl bg-white shadow-2xl ring-1 ring-gray-200 divide-y divide-gray-100">
                    @foreach ($this->resultados as $p)
                        <button type="button" wire:click="agregar('{{ $p->codigo }}')"
                                class="flex w-full items-center justify-between gap-3 px-3 py-2.5 text-left hover:bg-marca-50">
                            <span class="min-w-0">
                                <span class="font-mono text-xs text-gray-400">{{ $p->codigo }}</span>
                                <span class="text-sm text-tinta">{{ \Illuminate\Support\Str::title($p->descripcion) }}</span>
                            </span>
                            <span class="text-sm font-bold text-marca-700 whitespace-nowrap">${{ number_format($p->precioPesos($pedido->dolar), 0, ',', '.') }}</span>
                        </button>
                    @endforeach
                </div>
            @elseif (mb_strlen(trim($buscar)) >= 2)
                <div class="absolute left-0 right-0 top-full mt-1 z-50 rounded-xl bg-white shadow-2xl ring-1 ring-gray-200 px-3 py-2.5 text-xs text-gray-400">
                    Sin resultados (o ya están en el pedido).
                </div>
            @endif
        </div>
    </div>

    @error('lineas') <p class="mt-3 rounded-xl bg-red-50 text-red-700 px-4 py-2 text-sm font-semibold">{{ $message }}</p> @enderror

    {{-- Renglones --}}
    <div class="mt-4 space-y-2">
        @forelse ($lineas as $i => $l)
            @php($tec = max(0, (int) $l['cantidad'] - (int) $l['marcas']))
            <div wire:key="ln-{{ $i }}-{{ $l['codigo'] }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-tinta">
                            {{ \Illuminate\Support\Str::title($l['descripcion']) }}
                            @if ($l['color']) <span class="text-gray-400">· {{ $l['color'] }}</span> @endif
                            @if (!empty($l['variante'])) <span class="font-semibold text-marca-700">· {{ $l['variante'] }}</span> @endif
                        </p>
                        <p class="font-mono text-xs text-gray-400">{{ $l['codigo'] }} · ${{ number_format($l['precio'], 0, ',', '.') }} c/u</p>
                    </div>
                    <button type="button" wire:click="quitar({{ $i }})" class="text-xs font-semibold text-red-500 hover:text-red-700">Quitar</button>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Cantidad</label>
                        <input type="number" min="0" wire:model.live="lineas.{{ $i }}.cantidad"
                               class="w-full rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Con factura (Marcas)</label>
                        <input type="number" min="0" max="{{ $l['cantidad'] }}" wire:model.live="lineas.{{ $i }}.marcas"
                               class="w-full rounded-xl border-2 border-marca-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Sin factura (Tecnocel)</label>
                        <div class="rounded-xl bg-gray-50 px-3 py-2 text-sm text-gray-600">{{ $tec }}</div>
                    </div>
                    <div class="flex items-end gap-1.5">
                        <button type="button" wire:click="todoMarcas({{ $i }})" class="flex-1 rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 text-xs font-bold py-2">Todo M</button>
                        <button type="button" wire:click="todoTecnocel({{ $i }})" class="flex-1 rounded-lg border-2 border-gray-200 text-gray-600 hover:bg-gray-50 text-xs font-bold py-2">Todo T</button>
                    </div>
                </div>

                @php($precioTec = $ivaPct ? (int) round($l['precio'] / (1 + $ivaPct / 100)) : (int) $l['precio'])
                @php($subtotalLinea = (int) $l['marcas'] * (int) $l['precio'] + $tec * $precioTec)
                <p class="mt-2 text-right text-xs text-gray-400">
                    Subtotal: ${{ number_format($subtotalLinea, 0, ',', '.') }}
                </p>
            </div>
        @empty
            <p class="rounded-2xl bg-white ring-1 ring-gray-100 p-6 text-center text-gray-500">No quedan renglones. Agregá al menos uno.</p>
        @endforelse
    </div>

    {{-- Barra inferior: subtotales por base + guardar --}}
    <div class="fixed bottom-0 left-0 right-0 z-40 border-t border-gray-200 bg-white/95 backdrop-blur px-4 py-3">
        <div class="mx-auto max-w-5xl flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm">
                <span class="text-tinta"><strong class="text-marca-700">Marcas</strong> (c/factura): ${{ number_format($totalMarcas, 0, ',', '.') }}</span>
                <span class="text-tinta"><strong class="text-gray-600">Tecnocel</strong> (s/factura): ${{ number_format($totalTecnocel, 0, ',', '.') }}</span>
                <span class="font-bold text-tinta">Total: ${{ number_format($totalMarcas + $totalTecnocel, 0, ',', '.') }} · {{ $unidades }} u.</span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold
                    {{ $destino === 'split' ? 'bg-amber-100 text-amber-800' : ($destino === 'tecnocel' ? 'bg-gray-200 text-gray-700' : 'bg-marca-100 text-marca-700') }}">
                    {{ $destino === 'split' ? 'Se parte en 2 pedidos' : ($destino === 'tecnocel' ? 'Todo sin factura' : 'Todo con factura') }}
                </span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('gestion.pedidos') }}" wire:navigate class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</a>
                <button wire:click="guardar" wire:loading.attr="disabled"
                        class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-6 py-2 text-sm transition">Guardar</button>
            </div>
        </div>
    </div>
</div>

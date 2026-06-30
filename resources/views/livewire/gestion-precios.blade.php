<div class="mx-auto max-w-4xl px-4 py-8">
    <h1 class="font-display text-2xl font-bold text-tinta">Modificador de precios</h1>
    <p class="text-sm text-gray-500">Subí o bajá precios por porcentaje: un artículo, varios, una categoría o todo. Siempre con vista previa y opción de deshacer.</p>

    @if (session('ok'))
        <div class="mt-4 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-3 text-sm font-semibold text-lima-800">✓ {{ session('ok') }}</div>
    @endif

    {{-- 1) ALCANCE --}}
    <div class="mt-5 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
        <label class="block text-sm font-semibold text-tinta mb-2">1 · ¿A qué le cambio el precio?</label>
        <div class="flex flex-wrap gap-2">
            @foreach (['todo' => 'Todo el catálogo', 'categoria' => 'Una categoría', 'seleccion' => 'Artículos puntuales'] as $val => $txt)
                <button type="button" wire:click="$set('alcance', '{{ $val }}')"
                    class="rounded-xl px-4 py-2 text-sm font-bold ring-2 transition {{ $alcance === $val ? 'bg-marca-600 text-white ring-marca-600' : 'bg-white text-gray-600 ring-gray-200 hover:ring-marca-300' }}">{{ $txt }}</button>
            @endforeach
        </div>

        @if ($alcance === 'categoria')
            <div class="mt-3">
                <select wire:model.live="categoria" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                    @foreach ($this->categorias() as $clave => $label)
                        <option value="{{ $clave }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($alcance === 'seleccion')
            <div class="mt-3">
                <div class="relative max-w-md">
                    <input type="text" autocomplete="off" wire:model.live.debounce.300ms="buscar"
                        placeholder="Buscar artículo por código o nombre…"
                        class="w-full rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                    @if ($this->resultados->isNotEmpty())
                        <div class="absolute left-0 right-0 top-full mt-1 z-50 max-h-72 overflow-y-auto rounded-xl bg-white shadow-2xl ring-1 ring-gray-200 divide-y divide-gray-100">
                            @foreach ($this->resultados as $r)
                                <button type="button" wire:click="agregar('{{ $r->codigo }}')" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left hover:bg-marca-50">
                                    <span class="text-sm text-tinta">{{ \Illuminate\Support\Str::title($r->descripcion) }}</span>
                                    <span class="font-mono text-xs text-gray-400">{{ $r->codigo }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                @error('seleccion') <p class="mt-1 text-xs text-red-600 font-semibold">{{ $message }}</p> @enderror
                @if ($seleccion)
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($seleccion as $c)
                            <span class="inline-flex items-center gap-1 rounded-lg bg-marca-50 text-marca-700 text-xs font-semibold px-2 py-1">
                                {{ $c }}
                                <button type="button" wire:click="quitar('{{ $c }}')" class="text-marca-400 hover:text-red-500">✕</button>
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- 2) AJUSTE --}}
    <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
        <label class="block text-sm font-semibold text-tinta mb-2">2 · ¿Cuánto?</label>
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex gap-2">
                <button type="button" wire:click="$set('direccion', 'subir')"
                    class="rounded-xl px-4 py-2 text-sm font-bold ring-2 transition {{ $direccion === 'subir' ? 'bg-lima-500 text-white ring-lima-500' : 'bg-white text-gray-600 ring-gray-200' }}">▲ Subir</button>
                <button type="button" wire:click="$set('direccion', 'bajar')"
                    class="rounded-xl px-4 py-2 text-sm font-bold ring-2 transition {{ $direccion === 'bajar' ? 'bg-red-500 text-white ring-red-500' : 'bg-white text-gray-600 ring-gray-200' }}">▼ Bajar</button>
            </div>
            <div class="flex items-center gap-1">
                <input type="number" step="0.01" min="0" max="500" wire:model.live.debounce.300ms="porcentaje"
                    placeholder="0" class="w-28 rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                <span class="text-lg font-bold text-gray-500">%</span>
            </div>
        </div>
        @error('porcentaje') <p class="mt-2 text-xs text-red-600 font-semibold">{{ $message }}</p> @enderror
    </div>

    {{-- 3) PREVIEW --}}
    @php($pct = is_numeric($porcentaje) ? (float) $porcentaje : 0)
    @if ($pct > 0)
        <div class="mt-4 rounded-2xl bg-marca-50/50 ring-1 ring-marca-100 p-4">
            <p class="text-sm font-bold text-tinta">
                Se {{ $direccion === 'bajar' ? 'bajarán' : 'subirán' }} <span class="text-marca-700">{{ $pct }}%</span>
                los precios de <span class="text-marca-700">{{ $this->cantidad }}</span> artículo(s).
            </p>
            @if ($this->ejemplos)
                <div class="mt-2 space-y-1">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Ejemplos (USD):</p>
                    @foreach ($this->ejemplos as $e)
                        <p class="text-sm text-gray-600">
                            <span class="font-mono text-xs text-gray-400">{{ $e['codigo'] }}</span>
                            {{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::title($e['descripcion']), 30) }}:
                            <span class="text-gray-400 line-through">{{ number_format($e['antes'], 2) }}</span>
                            <span class="font-bold text-tinta">→ {{ number_format($e['despues'], 2) }}</span>
                        </p>
                    @endforeach
                </div>
            @endif
            <button type="button" wire:click="aplicar" wire:loading.attr="disabled" wire:target="aplicar"
                wire:confirm="¿Aplicar el cambio de precios a {{ $this->cantidad }} artículo(s)? Podés deshacerlo después."
                class="mt-3 rounded-xl bg-marca-600 hover:bg-marca-700 disabled:opacity-50 text-white font-bold px-6 py-2.5 text-sm transition">
                <span wire:loading.remove wire:target="aplicar">Aplicar cambio de precios</span>
                <span wire:loading wire:target="aplicar">Aplicando…</span>
            </button>
        </div>
    @endif

    {{-- 4) HISTORIAL --}}
    <div class="mt-6">
        <h2 class="font-display text-lg font-bold text-tinta">Historial</h2>
        @if ($historial->isEmpty())
            <p class="mt-2 text-sm text-gray-400">Todavía no hiciste ajustes de precio.</p>
        @else
            <div class="mt-2 space-y-2">
                @foreach ($historial as $h)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white ring-1 ring-gray-100 p-3 {{ $h->revertido ? 'opacity-60' : '' }}">
                        <div class="text-sm">
                            <span class="font-bold {{ $h->porcentaje < 0 ? 'text-red-600' : 'text-lima-700' }}">
                                {{ $h->porcentaje < 0 ? '▼' : '▲' }} {{ number_format(abs($h->porcentaje), 2) }}%
                            </span>
                            <span class="text-gray-600">· {{ $h->alcanceLabel() }} · {{ $h->cantidad }} art.</span>
                            <span class="block text-xs text-gray-400">{{ $h->created_at->format('d/m/Y H:i') }} · {{ $h->aplicado_por ?? '—' }}</span>
                        </div>
                        @if ($h->revertido)
                            <span class="rounded-lg bg-gray-100 text-gray-500 text-xs font-semibold px-3 py-1.5">Revertido</span>
                        @else
                            <button type="button" wire:click="revertir({{ $h->id }})"
                                wire:confirm="¿Deshacer este ajuste y restaurar los precios anteriores de {{ $h->cantidad }} artículo(s)?"
                                class="rounded-lg border-2 border-gray-200 text-gray-600 hover:border-red-300 hover:text-red-600 text-xs font-bold px-3 py-1.5 transition">Deshacer</button>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

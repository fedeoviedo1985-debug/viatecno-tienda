<div class="mx-auto max-w-3xl px-4 py-8">
    @php $fmt = fn ($n) => '$' . number_format((float) $n, 0, ',', '.'); @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Mi ganancia</h1>
            <p class="text-sm text-gray-500">{{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</p>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-wide text-gray-400 mb-1">Período</label>
            <input type="month" wire:model.live="periodo"
                class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
        </div>
    </div>

    <div class="mt-5 grid sm:grid-cols-3 gap-3">
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Facturado de la empresa (neto)</p>
            <p class="mt-1 text-xl font-bold text-tinta">{{ $fmt($base) }}</p>
            <p class="mt-1 text-[11px] text-gray-400">Marcas (sin IVA) + Tecnocel, todo el equipo</p>
        </div>
        <div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <p class="text-[11px] uppercase tracking-wide text-gray-400">Tu participación</p>
            <div class="mt-1 flex items-center gap-1">
                <input type="number" min="0" max="100" step="0.5" wire:model="miPorcentaje" wire:change="guardar"
                    class="w-20 rounded-lg border-2 border-gray-200 px-2 py-1 text-lg font-bold text-tinta text-right outline-none focus:border-marca-400">
                <span class="text-lg font-bold text-tinta">%</span>
            </div>
            <p class="mt-1 text-[11px] text-gray-400">Editá tu porcentaje</p>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-lima-500 to-lima-600 text-white p-4">
            <p class="text-[11px] uppercase tracking-wide text-lima-50">Tu parte del período</p>
            <p class="mt-1 text-2xl font-bold">{{ $fmt($miParte) }}</p>
            <p class="mt-1 text-[11px] text-lima-50">{{ rtrim(rtrim(number_format($pct, 2, ',', '.'), '0'), ',') }}% de {{ $fmt($base) }}</p>
        </div>
    </div>

    <div class="mt-4 rounded-xl bg-marca-50 text-marca-800 text-xs px-3 py-2.5 ring-1 ring-marca-100">
        La base es lo facturado neto de la empresa en el período (Marcas sin IVA + Tecnocel).
    </div>

    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1500)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Guardado ✓
    </div>
</div>

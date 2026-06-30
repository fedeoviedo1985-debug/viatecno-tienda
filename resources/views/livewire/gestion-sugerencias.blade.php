<div class="mx-auto max-w-4xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Sugerencias de clientes</h1>
            <p class="text-sm text-gray-500">Qué piden los clientes que traigamos. Insumo para compras.</p>
        </div>
        <select wire:model.live="filtro" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
            <option value="">Todas</option>
            <option value="pendientes">Pendientes</option>
            <option value="atendidas">Atendidas</option>
        </select>
    </div>

    <div class="mt-5 space-y-2">
        @forelse ($sugerencias as $s)
            <div wire:key="sug-{{ $s->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-4 {{ $s->atendida ? 'opacity-60' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm text-gray-800">{{ $s->texto }}</p>
                        <p class="mt-1 text-[11px] text-gray-400">{{ \Illuminate\Support\Str::title($s->razon_social) }} (N° {{ $s->cod_client }}) · {{ $s->created_at?->format('d/m/Y') }}</p>
                    </div>
                    <button wire:click="toggleAtendida({{ $s->id }})"
                        class="shrink-0 rounded-lg border-2 font-bold px-3 py-1.5 text-xs transition {{ $s->atendida ? 'border-gray-200 text-gray-400 hover:bg-gray-50' : 'border-lima-300 text-lima-700 hover:bg-lima-50' }}">
                        {{ $s->atendida ? '✓ Atendida' : 'Marcar atendida' }}
                    </button>
                </div>
            </div>
        @empty
            <p class="text-center text-gray-400 py-12">No hay sugerencias {{ $filtro ? 'en este filtro' : 'todavía' }}.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $sugerencias->links() }}</div>
</div>

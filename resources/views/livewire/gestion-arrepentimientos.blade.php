<div class="mx-auto max-w-4xl px-4 py-8">
    <h1 class="font-display text-2xl font-bold text-tinta">Arrepentimientos</h1>
    <p class="mt-1 text-sm text-gray-500">Solicitudes de revocación de compra (Botón de arrepentimiento). Por ley se devuelve sin costo dentro de los 10 días: contactá, coordiná y marcá atendido.</p>

    @if ($solicitudes->isEmpty())
        <div class="mt-10 text-center text-gray-400"><p class="text-4xl">🕊️</p><p class="mt-3 text-sm">Sin solicitudes.</p></div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($solicitudes as $s)
                <div wire:key="arr-{{ $s->id }}" class="rounded-2xl bg-white ring-1 {{ $s->atendido_at ? 'ring-gray-100 opacity-70' : 'ring-amber-200' }} p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-sm font-bold text-marca-700">{{ $s->numero }}</span>
                            <span class="text-sm font-semibold text-tinta">{{ $s->nombre }}</span>
                            @if ($s->pedido_numero)<span class="text-xs text-gray-400">pedido {{ $s->pedido_numero }}</span>@endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-400">{{ $s->created_at->format('d/m/Y H:i') }}</span>
                            @if ($s->atendido_at)
                                <span class="rounded-full bg-lima-50 text-lima-700 text-xs font-bold px-3 py-1">✓ Atendido</span>
                            @else
                                <button wire:click="marcarAtendido({{ $s->id }})" wire:confirm="¿Marcar como atendido?"
                                    class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-3 py-1.5 text-xs transition">Marcar atendido</button>
                            @endif
                        </div>
                    </div>
                    <p class="mt-2 text-sm text-gray-600 whitespace-pre-line">{{ $s->detalle }}</p>
                    <p class="mt-2 text-xs text-gray-400">{{ $s->email }}@if ($s->telefono) · {{ $s->telefono }}@endif @if ($s->atendido_at) · atendido por {{ $s->atendido_por }} el {{ $s->atendido_at->format('d/m/Y') }}@endif</p>
                </div>
            @endforeach
        </div>
    @endif
</div>

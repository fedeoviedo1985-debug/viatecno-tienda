<div>
    @if ($variantes->isNotEmpty())
        <div class="space-y-2">
            @foreach ($variantes as $v)
                <div class="flex items-center gap-3">
                    <span class="h-6 w-6 rounded-full border border-black/10 shrink-0" style="background:{{ $v->swatchCss() }}"></span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-tinta truncate">{{ $v->colorLabel() }}</p>
                        <p class="text-[11px] text-gray-400">${{ number_format($v->precioVigentePesos(), 0, ',', '.') }}</p>
                    </div>
                    <input type="number" min="0" inputmode="numeric" placeholder="0"
                           wire:model="cantidades.{{ $v->codigo }}"
                           class="w-16 text-center border-2 border-gray-200 rounded-lg py-1 text-sm outline-none focus:border-marca-400">
                </div>
            @endforeach
        </div>

        <button wire:click="agregarSeleccion"
                class="mt-3 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold py-3 text-sm transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Agregar al pedido
        </button>
    @endif
</div>

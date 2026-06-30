<div class="mx-auto max-w-2xl px-4 py-8">
    <h1 class="font-display text-2xl font-bold text-tinta">Sugerí un producto</h1>
    <p class="text-sm text-gray-500">¿Buscás algo que no está en el catálogo? Contanos qué te gustaría que traigamos.</p>

    <div class="mt-5 rounded-2xl bg-white ring-1 ring-gray-100 p-5">
        <textarea wire:model="texto" rows="3" placeholder="ej. Cargadores rápidos de 65W, fundas para iPhone 16…"
            class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400 resize-none"></textarea>
        @error('texto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        <button wire:click="enviar" class="mt-3 rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-5 py-2.5 text-sm transition">Enviar sugerencia</button>
    </div>

    @if ($mias->isNotEmpty())
        <h2 class="mt-6 text-sm font-bold text-tinta">Tus sugerencias</h2>
        <ul class="mt-2 space-y-2">
            @foreach ($mias as $s)
                <li class="rounded-xl bg-white ring-1 ring-gray-100 px-4 py-3 text-sm">
                    <p class="text-gray-700">{{ $s->texto }}</p>
                    <p class="mt-1 text-[11px] text-gray-400">{{ $s->created_at?->format('d/m/Y') }}
                        @if ($s->atendida) · <span class="text-lima-600 font-semibold">vista por el equipo ✓</span> @endif
                    </p>
                </li>
            @endforeach
        </ul>
    @endif

    <div x-data="{ show: false }" x-on:sugerencia-enviada.window="show = true; setTimeout(() => show = false, 2000)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        ¡Gracias! Tu sugerencia llegó al equipo ✓
    </div>
</div>

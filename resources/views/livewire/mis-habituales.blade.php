<div>
    @if ($productos->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-8">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-xl sm:text-2xl font-bold text-tinta">🔁 Comprá de nuevo</h2>
                <span class="text-sm text-gray-400">Lo que pedís seguido</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3">
                @foreach ($productos as $p)
                    <div wire:key="hab-{{ $p->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-3 flex flex-col">
                        <div class="h-24 grid place-items-center overflow-hidden rounded-xl bg-gray-50 mb-2">
                            @if ($p->fotoUrl())
                                <img src="{{ $p->fotoUrl() }}" alt="" class="h-full w-full object-contain p-1 bg-white">
                            @else
                                <span class="text-3xl">{{ $p->categoriaIcono() }}</span>
                            @endif
                        </div>
                        <p class="text-xs font-semibold text-tinta line-clamp-2 leading-tight">{{ $p->nombreComercial() }}</p>
                        <p class="mt-0.5 text-[10px] text-gray-400">
                            Comprado {{ $p->habitual_veces }}× · última {{ \Carbon\Carbon::parse($p->habitual_ultima)->format('d/m/Y') }}
                        </p>
                        <div class="mt-auto pt-2">
                            <p class="text-sm font-extrabold text-marca-700">${{ number_format($p->precioPesos(), 0, ',', '.') }}</p>
                            @if ($p->habitual_precio > 0)
                                <p class="text-[10px] text-gray-400">última: ${{ number_format($p->habitual_precio, 0, ',', '.') }}</p>
                            @endif
                            <button wire:click="agregar('{{ $p->codigo }}')"
                                class="mt-1.5 w-full rounded-lg bg-lima-500 hover:bg-lima-600 text-white font-bold py-1.5 text-xs transition">+ Agregar</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div x-data="{ show: false }" x-on:agregado.window="show = true; setTimeout(() => show = false, 1400)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Agregado al carrito ✓
    </div>
</div>

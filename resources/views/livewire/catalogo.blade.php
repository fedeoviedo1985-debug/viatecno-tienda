<div x-data="{ catOpen: false }" class="mx-auto max-w-7xl px-4 py-6">

    {{-- Si hay una búsqueda activa, mostrá el término y un botón para limpiar --}}
    @if (trim($busqueda) !== '')
        <div class="flex items-center justify-center gap-2 text-sm text-gray-500 mb-1">
            <span>Resultados para <strong class="text-tinta">"{{ $busqueda }}"</strong></span>
            <button wire:click="limpiar" class="text-marca-600 font-semibold hover:underline">limpiar</button>
        </div>
    @endif

    <div class="flex gap-6">
        {{-- Sidebar categorías (desktop) --}}
        <aside class="hidden lg:block w-56 shrink-0">
            <div class="sticky top-24">
                <h2 class="px-3 mb-2 text-xs font-bold uppercase tracking-wider text-gray-400">Categorías</h2>
                @include('livewire.partials.lista-categorias')
            </div>
        </aside>

        {{-- Columna principal --}}
        <div class="flex-1 min-w-0">
            {{-- Botón categorías (mobile) --}}
            <button @click="catOpen = true"
                class="lg:hidden w-full mb-4 inline-flex items-center justify-between rounded-xl border-2 border-gray-200 px-4 py-3 text-sm font-bold text-tinta">
                <span class="inline-flex items-center gap-2">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    Categorías
                </span>
                <span class="text-marca-600">{{ $categoria === '' ? 'Todas' : \App\Support\Categoria::label($categoria) }}</span>
            </button>

            {{-- Aviso pedido sujeto a confirmación --}}
            <p class="mb-3 text-xs text-gray-400">
                Los pedidos son solicitudes <strong class="font-semibold text-gray-500">sujetas a confirmación de stock</strong>. Un asesor te confirma disponibilidad y cierre.
            </p>

            @if ($familiaMode)
                {{-- Modo pedido rápido: una tarjeta por familia (abre el pedido masivo por modelo) --}}
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
                    @foreach ($familias as $f)
                        <a href="{{ route('pedido-rapido', $f['slug']) }}" wire:navigate wire:key="fam-{{ $f['slug'] }}"
                           class="group flex flex-col rounded-2xl bg-white ring-1 ring-gray-100 hover:ring-marca-200 hover:shadow-lg transition overflow-hidden">
                            <div class="aspect-square grid place-items-center bg-gradient-to-br from-gray-50 to-gray-100 text-5xl overflow-hidden">
                                @if ($f['foto'])
                                    <img src="{{ $f['foto'] }}" alt="{{ $f['label'] }}" loading="lazy" class="h-full w-full object-contain p-3 bg-white">
                                @else
                                    {{ $f['icono'] }}
                                @endif
                            </div>
                            <div class="flex flex-col flex-1 p-3">
                                <p class="text-sm font-semibold text-tinta leading-tight line-clamp-2">{{ $f['label'] }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">{{ $f['modelos'] }} modelos</p>
                                <span class="mt-auto pt-3 inline-flex items-center justify-center gap-1.5 rounded-xl bg-marca-600 group-hover:bg-marca-700 text-white font-bold py-2.5 text-sm transition">
                                    Pedir por modelo
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @elseif ($grupos->isEmpty())
                <div class="text-center py-20">
                    <p class="text-5xl">🔍</p>
                    <p class="mt-4 text-lg font-semibold text-tinta">No encontramos productos</p>
                    <p class="mt-1 text-sm text-gray-500">Probá con otro modelo o término.</p>
                    <button wire:click="limpiar" class="mt-5 rounded-full bg-marca-600 hover:bg-marca-700 text-white font-bold px-5 py-2.5 text-sm transition">Ver todo el catálogo</button>
                </div>
            @else
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
                    @foreach ($grupos as $g)
                        @include('livewire.partials.tarjeta-producto', ['vars' => $variantes[$g->grupo] ?? collect()])
                    @endforeach
                </div>

                <div class="mt-8">{{ $grupos->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Panel de categorías (mobile, slide-over) --}}
    <div x-show="catOpen" x-cloak class="lg:hidden fixed inset-0 z-50" x-transition.opacity>
        <div @click="catOpen = false" class="absolute inset-0 bg-tinta/40"></div>
        <div class="absolute left-0 top-0 h-full w-72 max-w-[80%] bg-white shadow-2xl p-4 overflow-y-auto"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold uppercase tracking-wider text-gray-400">Categorías</h2>
                <button @click="catOpen = false" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
            </div>
            @include('livewire.partials.lista-categorias', ['enDrawer' => true])
        </div>
    </div>

    {{-- Toast "agregado" --}}
    <div x-data="{ show: false }"
         x-on:agregado.window="show = true; clearTimeout(window.__t); window.__t = setTimeout(() => show = false, 2200)"
         x-show="show" x-cloak x-transition
         class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 flex items-center gap-2 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        <svg class="h-5 w-5 text-lima-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        Agregado al pedido
    </div>
</div>

{{-- Lista vertical de categorías. Usada en el sidebar (desktop) y el drawer (mobile). --}}
<nav class="space-y-1">
    <button wire:click="$set('categoria','')" @click="catOpen = false"
        class="w-full flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $categoria === '' ? 'bg-marca-600 text-white' : 'text-tinta hover:bg-marca-50' }}">
        <span class="inline-flex items-center gap-2.5"><span class="text-lg">🗂️</span> Todas</span>
        <span class="text-xs {{ $categoria === '' ? 'text-white/70' : 'text-gray-400' }}">{{ $totalPublicable }}</span>
    </button>

    @foreach ($categorias as $c)
        <button wire:click="filtrarCategoria('{{ $c['clave'] }}')" @click="catOpen = {{ $c['tieneSub'] ? 'true' : 'false' }}"
            class="w-full flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $categoria === $c['clave'] ? 'bg-marca-600 text-white' : 'text-tinta hover:bg-marca-50' }}">
            <span class="inline-flex items-center gap-2.5 min-w-0">
                <span class="text-lg shrink-0">{{ $c['icono'] }}</span>
                <span class="truncate">{{ $c['label'] }}</span>
            </span>
            <span class="text-xs shrink-0 {{ $categoria === $c['clave'] ? 'text-white/70' : 'text-gray-400' }}">{{ $c['count'] }}</span>
        </button>

        {{-- 2º nivel: subcategorías de la categoría activa (p.ej. tipos de funda) --}}
        @if ($categoria === $c['clave'] && $subcategorias->isNotEmpty())
            <div class="ml-3 pl-3 border-l-2 border-marca-100 space-y-1 py-1">
                @foreach ($subcategorias as $s)
                    <button wire:click="filtrarSub('{{ $s['clave'] }}')" @click="catOpen = false"
                        class="w-full flex items-center justify-between rounded-lg px-3 py-2 text-[13px] font-medium transition {{ $subcategoria === $s['clave'] ? 'bg-lima-100 text-lima-800' : 'text-gray-600 hover:bg-gray-50' }}">
                        <span class="truncate">{{ $s['label'] }}</span>
                        <span class="text-xs shrink-0 {{ $subcategoria === $s['clave'] ? 'text-lima-700/70' : 'text-gray-400' }}">{{ $s['count'] }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    @endforeach
</nav>

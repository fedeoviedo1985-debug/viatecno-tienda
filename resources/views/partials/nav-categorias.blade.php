{{-- Menú de categorías (storefront, estilo retail).
     Mapeado a las categorías REALES (App\Support\Categoria, alimentadas por el árbol de
     clasificación del Tango de Via Tecno). Cada link va a /productos?categoria=slug.
     Se muestra/oculta con el ajuste 'mostrar_menu_categorias'. --}}
@php
    $menuCats = [
        ['nombre' => 'Celulares y Accesorios', 'slug' => 'fundas', 'icono' => '📱', 'sub' => [
            'Fundas y covers' => 'fundas', 'Agendas' => 'agendas', 'Vidrios y protección' => 'vidrios',
            'Cargadores' => 'cargadores', 'Baterías y pilas' => 'energia', 'Soportes y trípodes' => 'soportes',
        ]],
        ['nombre' => 'Computación', 'slug' => 'computacion', 'icono' => '💻', 'sub' => [
            'Todo Computación' => 'computacion', 'Cables' => 'cables', 'Adaptadores' => 'adaptadores',
            'Conectividad y redes' => 'redes',
        ]],
        ['nombre' => 'Audio', 'slug' => 'audio', 'icono' => '🎧', 'sub' => []],
        ['nombre' => 'Gaming', 'slug' => 'gaming', 'icono' => '🎮', 'sub' => []],
        ['nombre' => 'Smartwatch', 'slug' => 'smartwatch', 'icono' => '⌚', 'sub' => []],
        ['nombre' => 'Cámaras y Foto', 'slug' => 'camaras', 'icono' => '📷', 'sub' => []],
        ['nombre' => 'Accesorios', 'slug' => 'accesorios', 'icono' => '✨', 'sub' => []],
    ];
    $urlCat = fn ($slug) => route('productos') . '?categoria=' . $slug;
@endphp

<nav class="bg-marca-700 text-white shadow-sm" aria-label="Categorías">
    <div class="mx-auto max-w-7xl px-4">

        {{-- DESKTOP: barra horizontal con mega-menú --}}
        <ul class="hidden lg:flex items-stretch gap-1">
            @foreach ($menuCats as $cat)
                <li x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" class="relative">
                    <a href="{{ $urlCat($cat['slug']) }}" wire:navigate
                       class="flex items-center gap-1.5 px-3 py-3 text-sm font-semibold hover:bg-marca-800 transition"
                       @click="open = false">
                        <span>{{ $cat['icono'] }}</span>{{ $cat['nombre'] }}
                        @if ($cat['sub'])
                            <svg class="h-3.5 w-3.5 opacity-70" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        @endif
                    </a>
                    @if ($cat['sub'])
                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                         class="absolute left-0 top-full z-50 w-64 rounded-b-xl bg-white text-tinta shadow-xl ring-1 ring-black/5 py-2">
                        @foreach ($cat['sub'] as $nombre => $slug)
                            <a href="{{ $urlCat($slug) }}" wire:navigate
                               class="block px-4 py-2 text-sm hover:bg-marca-50 hover:text-marca-700 transition">{{ $nombre }}</a>
                        @endforeach
                        <div class="mt-1 border-t border-gray-100 pt-1">
                            <a href="{{ $urlCat($cat['slug']) }}" wire:navigate
                               class="block px-4 py-2 text-sm font-semibold text-marca-700 hover:bg-marca-50">Ver todo en {{ $cat['nombre'] }} →</a>
                        </div>
                    </div>
                    @endif
                </li>
            @endforeach
            <li class="ml-auto">
                <a href="{{ route('productos') }}" wire:navigate
                   class="flex items-center gap-1.5 px-3 py-3 text-sm font-bold text-lima-300 hover:bg-marca-800 transition">
                    🔥 Ofertas
                </a>
            </li>
        </ul>

        {{-- MOBILE / TABLET: botón que abre acordeón de categorías --}}
        <div x-data="{ open: false, sub: null }" class="lg:hidden">
            <button @click="open = !open"
                    class="w-full flex items-center justify-between py-3 text-sm font-semibold">
                <span class="flex items-center gap-2">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    Categorías
                </span>
                <svg class="h-4 w-4 transition" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
            </button>
            <div x-show="open" x-cloak x-collapse class="pb-2">
                <ul class="rounded-xl bg-marca-800/60 divide-y divide-marca-600/40">
                    @foreach ($menuCats as $i => $cat)
                        <li>
                            @if ($cat['sub'])
                                <button @click="sub === {{ $i }} ? sub = null : sub = {{ $i }}"
                                        class="w-full flex items-center justify-between px-3 py-2.5 text-sm font-semibold">
                                    <span class="flex items-center gap-2">{{ $cat['icono'] }} {{ $cat['nombre'] }}</span>
                                    <svg class="h-4 w-4 transition" :class="sub === {{ $i }} && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                </button>
                                <div x-show="sub === {{ $i }}" x-cloak x-collapse class="pb-2">
                                    @foreach ($cat['sub'] as $nombre => $slug)
                                        <a href="{{ $urlCat($slug) }}" wire:navigate
                                           class="block px-6 py-2 text-sm text-marca-100 hover:text-white">{{ $nombre }}</a>
                                    @endforeach
                                    <a href="{{ $urlCat($cat['slug']) }}" wire:navigate
                                       class="block px-6 py-2 text-sm font-semibold text-white">Ver todo en {{ $cat['nombre'] }} →</a>
                                </div>
                            @else
                                <a href="{{ $urlCat($cat['slug']) }}" wire:navigate
                                   class="w-full flex items-center gap-2 px-3 py-2.5 text-sm font-semibold">{{ $cat['icono'] }} {{ $cat['nombre'] }}</a>
                            @endif
                        </li>
                    @endforeach
                    <li>
                        <a href="{{ route('productos') }}" wire:navigate
                           class="block px-3 py-2.5 text-sm font-bold text-lima-300">🔥 Ofertas y catálogo completo</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>

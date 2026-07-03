@extends('layouts.app')

@section('content')
    @include('partials.popup')

    {{-- HERO --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-marca-700 via-marca-800 to-marca-950">
        <div class="absolute -top-32 -right-24 h-96 w-96 rounded-full bg-lima-500/20 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-24 h-96 w-96 rounded-full bg-marca-400/20 blur-3xl"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-16 sm:py-20 grid lg:grid-cols-2 gap-10 lg:gap-12 items-center">
            {{-- Texto --}}
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-lima-500/15 text-lima-300 px-3 py-1 text-sm font-semibold ring-1 ring-lima-500/30">Envíos a todo el país · Retiro en local</span>
                <h1 class="mt-5 font-display text-4xl sm:text-5xl xl:text-6xl font-extrabold text-white leading-[1.05]">
                    Tu tienda de <span class="text-lima-400">tecnología</span> y accesorios
                </h1>
                <p class="mt-5 text-lg text-marca-100/90">
                    Accesorios para celular, computación, audio, gaming y mucho más. Comprá online al mejor precio, con envíos a todo el país o retiralo en nuestro local de Mar del Plata.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="/productos" class="inline-flex items-center gap-2 rounded-full bg-lima-500 hover:bg-lima-600 text-white font-bold px-6 py-3.5 text-lg shadow-lg shadow-lima-500/30 transition">
                        Ver catálogo
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                    @guest
                        <a href="/login" class="inline-flex items-center gap-2 rounded-full bg-white/10 hover:bg-white/20 text-white font-semibold px-6 py-3.5 text-lg ring-1 ring-white/30 transition">
                            Ingresar
                        </a>
                    @endguest
                </div>
            </div>

            {{-- Carrusel (auto-rotativo con Alpine). Usa los banners cargados en el admin;
                 si no hay ninguno con imagen, cae a los slides de diseño por defecto. --}}
            @php
                $banners = \App\Models\Banner::activos()->whereNotNull('imagen')->get();
                // Sin banners cargados: el hero muestra FOTOS REALES de producto (tomas
                // propias que ya hay) en vez de las placas de degradado de marca.
                $fotosHero = $banners->isEmpty()
                    ? \App\Models\Producto::publicable()->whereNotNull('foto')->where('foto', '!=', '')
                        ->orderByDesc('destacado')->orderBy('id')->take(6)->get()
                    : collect();
                $heroN = $banners->isNotEmpty() ? $banners->count() : ($fotosHero->isNotEmpty() ? $fotosHero->count() : 4);
            @endphp
            <div x-data="{ s: 0, n: {{ $heroN }}, timer: null,
                    start(){ this.timer = setInterval(() => this.s = (this.s + 1) % this.n, 3500) },
                    go(i){ this.s = i; clearInterval(this.timer); this.start() } }"
                 x-init="n = {{ $heroN }}; start()" class="relative">
                <div class="relative h-72 sm:h-80 xl:h-96">
                    @if ($banners->isNotEmpty())
                        @foreach ($banners as $i => $b)
                            <div x-show="s === {{ $i }}"
                                 x-transition:enter="transition ease-out duration-700" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-300 absolute inset-0" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                 class="absolute inset-0">
                                <a @if ($b->link) href="{{ $b->link }}" wire:navigate @endif class="block h-full w-full rounded-3xl overflow-hidden shadow-2xl ring-1 ring-white/10 relative">
                                    <img src="{{ $b->imagenUrl() }}" alt="{{ $b->titulo }}" class="absolute inset-0 h-full w-full object-cover">
                                    @if ($b->titulo || $b->subtitulo)
                                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-tinta/80 to-transparent p-6">
                                            @if ($b->titulo)<h3 class="font-display text-2xl font-bold text-white drop-shadow">{{ $b->titulo }}</h3>@endif
                                            @if ($b->subtitulo)<p class="text-white/90 mt-1">{{ $b->subtitulo }}</p>@endif
                                        </div>
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    @elseif ($fotosHero->isNotEmpty())
                        @foreach ($fotosHero as $i => $p)
                            <div x-show="s === {{ $i }}"
                                 x-transition:enter="transition ease-out duration-700" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-300 absolute inset-0" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                 class="absolute inset-0">
                                <a href="{{ route('productos') }}?categoria={{ $p->categoria }}" wire:navigate class="block h-full w-full rounded-3xl overflow-hidden shadow-2xl ring-1 ring-white/10 relative bg-white">
                                    <img src="{{ $p->fotoUrl() }}" alt="{{ $p->nombreComercial() }}" class="absolute inset-0 h-full w-full object-contain p-6">
                                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-tinta/80 to-transparent p-6">
                                        <h3 class="font-display text-2xl font-bold text-white drop-shadow">{{ $p->nombreComercial() }}</h3>
                                        <p class="text-white/90 mt-1">{{ $p->categoriaLabel() }}</p>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    @else
                        @foreach ([
                            ['from-lima-400 to-lima-700','📱','Fundas y Covers','Todos los modelos, todos los colores'],
                            ['from-marca-400 to-marca-700','🛡️','Vidrios Templados','Protección 9D · Clase A y B'],
                            ['from-lima-500 to-marca-600','🔌','Cables y Cargadores','Carga rápida, calidad garantizada'],
                            ['from-marca-500 to-lima-600','🎧','Audio','Auriculares y manos libres'],
                        ] as $i => [$grad, $emoji, $titulo, $sub])
                            <div x-show="s === {{ $i }}"
                                 x-transition:enter="transition ease-out duration-700" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-300 absolute inset-0" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                                 class="absolute inset-0 rounded-3xl bg-gradient-to-br {{ $grad }} p-8 flex flex-col justify-between shadow-2xl ring-1 ring-white/10">
                                <div class="text-7xl drop-shadow-lg">{{ $emoji }}</div>
                                <div>
                                    <h3 class="font-display text-2xl font-bold text-white drop-shadow">{{ $titulo }}</h3>
                                    <p class="text-white/85 mt-1">{{ $sub }}</p>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
                {{-- Indicadores --}}
                <div class="mt-5 flex justify-center gap-2">
                    <template x-for="i in n" :key="i">
                        <button @click="go(i-1)" :class="s === (i-1) ? 'bg-lima-400 w-7' : 'bg-white/30 w-2.5 hover:bg-white/50'" class="h-2.5 rounded-full transition-all" :aria-label="'Slide ' + i"></button>
                    </template>
                </div>
            </div>
        </div>
    </section>

    {{-- BENEFICIOS --}}
    <section class="border-b border-gray-100 bg-gray-50/50">
        <div class="mx-auto max-w-7xl px-4 py-8 grid grid-cols-1 sm:grid-cols-3 gap-6">
            @foreach ([
                ['M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z', 'Precios finales', 'Lo que ves es lo que pagás, con IVA incluido.'],
                ['M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-6.75', 'Envíos y retiro', 'A todo el país, o retiralo en nuestro local.'],
                ['M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z', 'Atención personalizada', 'Te asesoramos por WhatsApp en cada compra.'],
            ] as [$icon, $titulo, $texto])
                <div class="flex items-start gap-4">
                    <div class="shrink-0 grid place-items-center h-12 w-12 rounded-xl bg-marca-50 text-marca-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    </div>
                    <div>
                        <h3 class="font-display font-semibold text-tinta">{{ $titulo }}</h3>
                        <p class="text-sm text-gray-500 mt-0.5">{{ $texto }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- COMPRÁ DE NUEVO (clientes logueados: sus productos habituales) --}}
    @auth('web')
        <livewire:mis-habituales />
    @endauth

    {{-- CARRUSELES (Destacados + Más pedidos, datos reales) --}}
    <livewire:carruseles-home />

    {{-- CATEGORÍAS --}}
    @if (\App\Support\Ajustes::bool('mostrar_categorias_home', true))
    <section class="mx-auto max-w-7xl px-4 py-14">
        <div class="flex items-end justify-between">
            <div>
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-tinta">Explorá por categoría</h2>
                <p class="text-gray-500 mt-1">Encontrá lo que buscás en segundos.</p>
            </div>
            <a href="/productos" class="hidden sm:inline-flex items-center gap-1 text-marca-600 font-semibold hover:text-marca-700">Ver todo →</a>
        </div>
        <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach ([
                ['fundas','📱','Fundas','from-lima-400 to-lima-600'],
                ['computacion','💻','Computación','from-marca-400 to-marca-600'],
                ['cables','🔌','Cables','from-lima-500 to-marca-600'],
                ['cargadores','⚡','Cargadores','from-amber-400 to-lima-600'],
                ['audio','🎧','Audio','from-marca-500 to-lima-600'],
                ['gaming','🎮','Gaming','from-marca-400 to-lima-500'],
            ] as [$clave, $emoji, $nombre, $grad])
                @php($catFoto = \App\Support\FotoCategoria::deCategoria($clave))
                <a href="{{ route('productos') }}?categoria={{ $clave }}" wire:navigate
                   class="group relative aspect-[4/3] rounded-2xl overflow-hidden ring-1 ring-gray-200 hover:ring-lima-400 hover:shadow-lg hover:shadow-lima-500/10 transition">
                    @if ($catFoto)
                        <img src="{{ $catFoto }}" alt="{{ $nombre }}" loading="lazy"
                             class="absolute inset-0 h-full w-full object-cover group-hover:scale-105 transition duration-300">
                        <div class="absolute inset-0 bg-gradient-to-t from-tinta/85 via-tinta/25 to-transparent"></div>
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br {{ $grad }}"></div>
                        <div class="absolute inset-0 grid place-items-center">
                            <span class="text-5xl drop-shadow-lg group-hover:scale-110 transition">{{ $emoji }}</span>
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-t from-black/25 to-transparent"></div>
                    @endif
                    <div class="absolute inset-x-0 bottom-0 p-3 flex items-center justify-between gap-1">
                        <span class="font-semibold text-sm text-white drop-shadow">{{ $nombre }}</span>
                        @if ($catFoto)<span class="text-lg drop-shadow">{{ $emoji }}</span>@endif
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    {{-- SOBRE NOSOTROS (editable desde el panel: grupo "institucional") --}}
    @if (\App\Support\Ajustes::bool('institucional_activo') && trim(\App\Support\Ajustes::get('institucional_texto', '')) !== '')
        <section id="sobre-nosotros" class="mx-auto max-w-4xl px-4 py-14 text-center scroll-mt-24">
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-tinta">{{ \App\Support\Ajustes::get('institucional_titulo', 'Sobre nosotros') }}</h2>
            <p class="mt-4 text-gray-600 leading-relaxed whitespace-pre-line">{{ \App\Support\Ajustes::get('institucional_texto', '') }}</p>
        </section>
    @endif

    {{-- CTA registro (solo para visitantes no logueados) --}}
    @guest
    <section class="mx-auto max-w-7xl px-4 pb-16">
        <div class="rounded-3xl bg-gradient-to-r from-marca-600 to-marca-800 px-6 sm:px-12 py-12 text-center relative overflow-hidden">
            <div class="absolute -top-16 -right-10 h-64 w-64 rounded-full bg-lima-500/20 blur-3xl"></div>
            <h2 class="relative font-display text-2xl sm:text-3xl font-bold text-white">Creá tu cuenta y comprá online</h2>
            <p class="relative mt-2 text-marca-100">Registrate para hacer tus pedidos, seguir su estado y enterarte de las promos.</p>
            <a href="{{ route('registro') }}" class="relative mt-6 inline-flex items-center gap-2 rounded-full bg-lima-500 hover:bg-lima-600 text-white font-bold px-8 py-3.5 text-lg shadow-lg shadow-lima-500/30 transition">Crear cuenta</a>
        </div>
    </section>
    @endguest
@endsection

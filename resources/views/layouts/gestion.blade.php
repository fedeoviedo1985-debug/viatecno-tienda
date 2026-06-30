<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Gestión — Via Tecno')</title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="/img/isotipo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    @include('partials.recuperacion-assets')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-gray-50 text-tinta font-sans antialiased">

    @auth('staff')
    @php($staff = auth('staff')->user())
    <header class="bg-tinta text-white" x-data="{ nav: false }">
        <div class="mx-auto max-w-6xl px-4 py-3 flex items-center justify-between gap-3">
            {{-- Logo + nav (desktop) --}}
            <div class="flex items-center gap-2 min-w-0">
                <img src="/img/isotipo.png" alt="" class="h-8 w-auto bg-white rounded-lg p-1 shrink-0">
                <nav class="hidden lg:flex items-center gap-1 flex-wrap">
                    @include('partials.gestion-nav', ['mobile' => false])
                </nav>
            </div>

            {{-- Usuario + salir (desktop) · hamburguesa (mobile/tablet) --}}
            <div class="flex items-center gap-3 text-sm shrink-0">
                <span class="text-right leading-tight hidden sm:block">
                    <span class="block text-white/90 font-medium">{{ $staff?->name }}</span>
                    <span class="block text-[10px] uppercase tracking-wide text-lima-300 font-bold">{{ $staff?->rolLabel() }}</span>
                </span>
                <form method="POST" action="{{ route('gestion.logout') }}" class="hidden lg:block">@csrf
                    <button type="submit" class="rounded-lg bg-white/10 hover:bg-white/20 px-3 py-1.5 font-semibold transition">Salir</button>
                </form>
                <button @click="nav = !nav" class="lg:hidden h-10 w-10 grid place-items-center rounded-lg bg-white/10 hover:bg-white/20 transition" aria-label="Menú">
                    <svg x-show="!nav" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
                    <svg x-show="nav" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Drawer (mobile/tablet) --}}
        <div x-show="nav" x-cloak x-transition class="lg:hidden border-t border-white/10">
            <div class="mx-auto max-w-6xl px-4 py-3">
                <div class="mb-2 pb-2 border-b border-white/10 sm:hidden">
                    <p class="font-semibold text-white/90">{{ $staff?->name }}</p>
                    <p class="text-[10px] uppercase tracking-wide text-lima-300 font-bold">{{ $staff?->rolLabel() }}</p>
                </div>
                <nav class="grid grid-cols-2 gap-1">
                    @include('partials.gestion-nav', ['mobile' => true])
                </nav>
                <form method="POST" action="{{ route('gestion.logout') }}" class="mt-2 pt-2 border-t border-white/10">@csrf
                    <button type="submit" class="w-full rounded-lg bg-white/10 hover:bg-white/20 px-3 py-2.5 text-sm font-semibold transition">Cerrar sesión</button>
                </form>
            </div>
        </div>
    </header>
    @endauth

    {{-- Alerta si el sync de Tango quedó viejo: los datos (stock/precios/cuenta cte)
         pueden estar desactualizados. Solo aparece cuando hay un problema real. --}}
    @auth('staff')
    @php($syncHs = \App\Models\SyncEstado::horasDesdeUltimo())
    @if ($syncHs !== null && $syncHs >= 6)
        <div class="bg-amber-50 text-amber-800 text-sm text-center px-4 py-2 border-b border-amber-200">
            ⚠ Los datos de Tango no se actualizan hace {{ round($syncHs) }} h — el stock, los precios y la cuenta corriente pueden estar desactualizados. Revisá que el sync esté corriendo.
        </div>
    @endif
    @endauth

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Aviso de pedido nuevo: suena + muestra un cartel (lo dispara <livewire:aviso-pedidos>). --}}
    @auth('staff')
    <div x-data="{
            show: false, n: 0,
            beep() {
                try {
                    const a = new (window.AudioContext || window.webkitAudioContext)();
                    const o = a.createOscillator(), g = a.createGain();
                    o.connect(g); g.connect(a.destination); o.type = 'sine'; o.frequency.value = 880;
                    g.gain.setValueAtTime(0.0001, a.currentTime);
                    g.gain.exponentialRampToValueAtTime(0.3, a.currentTime + 0.02);
                    g.gain.exponentialRampToValueAtTime(0.0001, a.currentTime + 0.5);
                    o.start(); o.stop(a.currentTime + 0.55);
                } catch (e) {}
            }
         }"
         x-on:pedido-nuevo.window="n = $event.detail.n; show = true; beep(); clearTimeout(window.__pt); window.__pt = setTimeout(() => show = false, 9000)"
         x-show="show" x-cloak x-transition
         class="fixed bottom-5 right-5 z-[80] flex items-center gap-3 rounded-2xl bg-tinta text-white px-5 py-4 shadow-2xl ring-1 ring-white/10">
        <span class="text-2xl">🛒</span>
        <div>
            <p class="font-bold text-sm">¡Pedido nuevo!</p>
            <p class="text-xs text-white/70"><span x-text="n"></span> sin procesar</p>
        </div>
        <a href="{{ route('gestion.pedidos') }}" class="ml-2 rounded-lg bg-lima-500 hover:bg-lima-600 text-white text-xs font-bold px-3 py-2 transition">Ver</a>
        <button @click="show = false" class="text-white/60 hover:text-white text-lg leading-none">✕</button>
    </div>
    @endauth

    @livewireScripts
</body>
</html>

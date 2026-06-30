<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Via Tecno — Tecnología y accesorios')</title>
    <meta name="description" content="@yield('description', 'Tienda de tecnología y accesorios en Mar del Plata. Fundas, cables, cargadores, audio, gaming, computación y más. Envíos a todo el país.')">
    <link rel="icon" type="image/png" href="/img/isotipo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    @include('partials.recuperacion-assets')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-white text-tinta font-sans antialiased">

    {{-- Barra superior --}}
    <div class="bg-marca-600 text-white text-xs sm:text-sm">
        <div class="mx-auto max-w-7xl px-4 py-1.5 flex items-center justify-between gap-3">
            <span class="hidden md:block flex-1 truncate">@if (\App\Support\Ajustes::bool('barra_activa', true)){{ \App\Support\Ajustes::get('barra_texto', '') }}@endif</span>
            <livewire:cotizacion-dolar />
            <div class="flex-1 flex justify-end">
            <a href="https://wa.me/{{ \App\Support\Ajustes::get('empresa_whatsapp_link', '5492235300130') }}" target="_blank" class="inline-flex items-center gap-1.5 font-semibold hover:text-lima-300 transition">
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 001.51 5.26l-.999 3.648 3.738-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                {{ \App\Support\Ajustes::get('empresa_whatsapp', '223 530-0130') }}
            </a>
            </div>
        </div>
    </div>

    {{-- Header --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-gray-200">
        <div class="mx-auto max-w-7xl px-4 py-3 flex items-center gap-3 sm:gap-5">
            <a href="/" class="shrink-0" aria-label="Inicio">
                <img src="/img/logo.png" alt="Via Tecno" class="hidden sm:block h-12 w-auto">
                <img src="/img/isotipo.png" alt="Via Tecno" class="sm:hidden h-12 w-auto">
            </a>

            {{-- Buscador protagonista (único, fijo en el header) --}}
            <livewire:buscador />

            {{-- Acciones --}}
            <div class="flex items-center gap-2 shrink-0">
                @auth
                    {{-- Cuenta — DESKTOP (nombre + menú) --}}
                    <div x-data="{ open: false }" class="relative hidden sm:block">
                        <button @click="open = !open" @click.outside="open = false"
                            class="inline-flex items-center gap-2 rounded-full border-2 border-marca-600 text-marca-600 px-4 py-2 text-sm font-bold hover:bg-marca-50 transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"/></svg>
                            <span class="max-w-[10rem] truncate">{{ \Illuminate\Support\Str::title(auth()->user()->razon_social) }}</span>
                        </button>
                        <div x-show="open" x-cloak x-transition
                            class="absolute right-0 mt-2 w-56 rounded-xl bg-white shadow-lg ring-1 ring-gray-100 p-1.5 z-50">
                            @include('partials.cliente-menu')
                        </div>
                    </div>
                    {{-- Cuenta — MOBILE (icono que abre el mismo menú) --}}
                    <div x-data="{ open: false }" class="relative sm:hidden">
                        <button @click="open = !open" @click.outside="open = false" aria-label="Mi cuenta"
                            class="h-10 w-10 grid place-items-center rounded-full border-2 border-marca-600 text-marca-600 hover:bg-marca-50 transition">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0"/></svg>
                        </button>
                        <div x-show="open" x-cloak x-transition
                            class="absolute right-0 mt-2 w-60 rounded-xl bg-white shadow-lg ring-1 ring-gray-100 p-1.5 z-50">
                            @include('partials.cliente-menu')
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center rounded-full border-2 border-marca-600 text-marca-600 px-4 py-2 text-sm font-bold hover:bg-marca-50 transition">Iniciar sesión</a>
                    <a href="{{ route('login') }}" class="sm:hidden inline-flex items-center rounded-full border-2 border-marca-600 text-marca-600 px-3 py-2 text-xs font-bold hover:bg-marca-50 transition">Ingresar</a>
                @endauth
                <livewire:carrito-contador />
            </div>
        </div>
    </header>

    @auth('web')
        @php
            $codCli = auth('web')->user()->cod_client;
            $saldoCli = \App\Support\CuentaCorriente::saldo($codCli);
            $monedaCli = \App\Support\CuentaCorriente::moneda($codCli);
            $simbCli = $monedaCli === 'USD' ? 'US$ ' : '$';
            $decCli = $monedaCli === 'USD' ? 2 : 0;
        @endphp
        @if ($saldoCli > 0)
            <div x-data="{ ok: ! sessionStorage.getItem('saldo_ok') }" x-show="ok" x-cloak class="bg-amber-50 border-b border-amber-200">
                <div class="mx-auto max-w-7xl px-4 py-2 flex items-center justify-between gap-3 text-sm">
                    <p class="text-amber-800">💳 Tenés un <strong>saldo pendiente de {{ $simbCli }}{{ number_format($saldoCli, $decCli, ',', '.') }}</strong>. Podés seguir comprando; coordiná el pago con tu vendedor. <a href="{{ route('mi-cuenta') }}" class="underline font-semibold">Ver detalle</a></p>
                    <button @click="ok = false; sessionStorage.setItem('saldo_ok', '1')" class="text-amber-500 hover:text-amber-700 shrink-0" aria-label="Cerrar">✕</button>
                </div>
            </div>
        @endif
    @endauth

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-marca-900 text-marca-100 mt-16">
        <div class="mx-auto max-w-7xl px-4 py-12 grid grid-cols-1 sm:grid-cols-3 gap-8">
            <div>
                <img src="/img/isotipo.png" alt="Via Tecno" class="h-12 w-auto bg-white rounded-xl p-1.5">
                <p class="mt-4 text-sm text-marca-200">{{ \App\Support\Ajustes::get('empresa_tagline', 'Tecnología y accesorios. Venta minorista en Mar del Plata, con envíos a todo el país.') }}</p>
            </div>
            <div>
                <h3 class="font-display font-semibold text-white">Contacto</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    <li>{{ \App\Support\Ajustes::get('empresa_direccion', 'Mar del Plata, Bs. As.') }}</li>
                    <li>Tel: {{ \App\Support\Ajustes::get('empresa_telefono', '') }}</li>
                    <li>WhatsApp: {{ \App\Support\Ajustes::get('empresa_whatsapp', '223 530-0130') }}</li>
                    <li>{{ \App\Support\Ajustes::get('empresa_email', 'viatecno@hotmail.com.ar') }}</li>
                </ul>
            </div>
            <div>
                <h3 class="font-display font-semibold text-white">Accesos</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="/productos" class="hover:text-lima-300 transition">Catálogo</a></li>
                    @guest
                        <li><a href="{{ route('login') }}" class="hover:text-lima-300 transition">Iniciar sesión</a></li>
                    @else
                        <li>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit" class="hover:text-lima-300 transition">Cerrar sesión</button>
                            </form>
                        </li>
                    @endguest
                    <li><a href="/carrito" class="hover:text-lima-300 transition">Mi pedido</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-marca-800">
            <div class="mx-auto max-w-7xl px-4 py-5 text-xs text-marca-300 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>© {{ date('Y') }} Via Tecno — VIA MI FLOR NATAL SRL</span>
                <span>Tecnología y accesorios · Envíos a todo el país.</span>
            </div>
        </div>
    </footer>

    {{-- Visor de zoom estilo Mercado Libre (único y global). Cualquier foto de producto
         lo abre con $dispatch('zoom-open', { src, alt }). Pinch en celular, rueda/doble
         clic en compu, y botones +/− en cualquier dispositivo. La foto se muestra entera
         (object-contain, sin recorte) a resolución completa para inspeccionar la calidad. --}}
    <div x-data="zoomViewer"
         @zoom-open.window="abrir($event.detail)"
         @keydown.escape.window="cerrar()"
         @keydown.left.window="ir(-1)" @keydown.right.window="ir(1)"
         x-show="abierto" x-cloak
         class="fixed inset-0 z-[80] bg-black/90 select-none"
         x-transition.opacity>
        <button @click="cerrar()" class="absolute top-3 right-3 z-10 h-11 w-11 grid place-items-center rounded-full bg-white shadow-lg ring-1 ring-black/10 hover:bg-gray-100 text-tinta text-2xl" aria-label="Cerrar">✕</button>

        <div class="absolute inset-0 grid place-items-center overflow-hidden" style="touch-action: none;"
             @click.self="escala <= 1 && cerrar()"
             @pointerdown="onDown" @pointermove="onMove" @pointerup="onUp" @pointercancel="onUp" @pointerleave="onUp"
             @wheel.prevent="onWheel" @dblclick.prevent="alternar()">
            <img x-ref="img" :src="src" :alt="alt" draggable="false"
                 class="max-h-[90vh] max-w-[92vw] object-contain will-change-transform"
                 :style="`transform: translate(${tx}px, ${ty}px) scale(${escala}); transition: ${arrastrando ? 'none' : 'transform .12s ease-out'}; cursor: ${escala > 1 ? 'grab' : 'zoom-in'}`">
        </div>

        {{-- Navegación de galería (solo si hay más de una foto) --}}
        <template x-if="fotos.length > 1">
            <div>
                <button @click="ir(-1)" class="absolute left-3 top-1/2 -translate-y-1/2 z-10 h-11 w-11 grid place-items-center rounded-full bg-white/90 shadow-lg ring-1 ring-black/10 hover:bg-white text-tinta text-3xl leading-none" aria-label="Anterior">‹</button>
                <button @click="ir(1)" class="absolute right-3 top-1/2 -translate-y-1/2 z-10 h-11 w-11 grid place-items-center rounded-full bg-white/90 shadow-lg ring-1 ring-black/10 hover:bg-white text-tinta text-3xl leading-none" aria-label="Siguiente">›</button>
                <div class="absolute bottom-20 left-1/2 -translate-x-1/2 z-10 flex items-center gap-1.5 max-w-[92vw] overflow-x-auto px-2 py-1.5 rounded-2xl bg-white/90 shadow-lg ring-1 ring-black/10">
                    <template x-for="(f, i) in fotos" :key="i">
                        <button @click="idx = i; src = f; resetear()" class="h-12 w-12 shrink-0 rounded-lg overflow-hidden ring-2 transition" :class="i === idx ? 'ring-marca-500' : 'ring-transparent opacity-60 hover:opacity-100'">
                            <img :src="f" class="h-full w-full object-cover">
                        </button>
                    </template>
                </div>
            </div>
        </template>

        <div class="absolute bottom-5 left-1/2 -translate-x-1/2 z-10 flex items-center gap-1.5 rounded-full bg-white shadow-lg ring-1 ring-black/10 px-2 py-1.5 text-tinta">
            <button @click="zoomBoton(-1)" class="h-10 w-10 grid place-items-center rounded-full hover:bg-gray-100 text-2xl leading-none" aria-label="Alejar">−</button>
            <button @click="resetear()" class="px-3 h-10 grid place-items-center rounded-full text-xs font-semibold hover:bg-gray-100" aria-label="Ajustar a pantalla">Ajustar</button>
            <button @click="zoomBoton(1)" class="h-10 w-10 grid place-items-center rounded-full hover:bg-gray-100 text-2xl leading-none" aria-label="Acercar">+</button>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('zoomViewer', () => ({
                abierto: false, src: '', alt: '',
                fotos: [], idx: 0,
                escala: 1, tx: 0, ty: 0,
                arrastrando: false,
                MIN: 1, MAX: 4,
                _punteros: new Map(),
                _pinchDist: 0, _pinchEscala: 1,
                _panX: 0, _panY: 0, _panTx: 0, _panTy: 0,

                abrir(detail) {
                    // Acepta {fotos:[...], index, alt} (galería) o {src, alt} (compatibilidad).
                    const fotos = (detail.fotos && detail.fotos.length) ? detail.fotos : (detail.src ? [detail.src] : []);
                    if (!fotos.length) return;
                    this.fotos = fotos;
                    this.idx = Math.min(Math.max(0, detail.index || 0), fotos.length - 1);
                    this.src = this.fotos[this.idx];
                    this.alt = detail.alt || '';
                    this.resetear(); this.abierto = true;
                    document.body.style.overflow = 'hidden';
                },
                ir(dir) {
                    if (!this.abierto || this.fotos.length < 2) return;
                    this.idx = (this.idx + dir + this.fotos.length) % this.fotos.length;
                    this.src = this.fotos[this.idx];
                    this.resetear();
                },
                cerrar() {
                    this.abierto = false;
                    document.body.style.overflow = '';
                },
                resetear() { this.escala = 1; this.tx = 0; this.ty = 0; this._punteros.clear(); this.arrastrando = false; },

                _limitar() {
                    const img = this.$refs.img; if (!img) return;
                    const r = img.getBoundingClientRect();
                    const baseW = r.width / this.escala, baseH = r.height / this.escala;
                    const maxX = Math.max(0, (r.width - baseW) / 2);
                    const maxY = Math.max(0, (r.height - baseH) / 2);
                    this.tx = Math.min(maxX, Math.max(-maxX, this.tx));
                    this.ty = Math.min(maxY, Math.max(-maxY, this.ty));
                },

                onDown(e) {
                    this._punteros.set(e.pointerId, { x: e.clientX, y: e.clientY });
                    if (this._punteros.size === 2) {
                        const [a, b] = [...this._punteros.values()];
                        this._pinchDist = Math.hypot(a.x - b.x, a.y - b.y);
                        this._pinchEscala = this.escala;
                        this.arrastrando = true;
                    } else if (this._punteros.size === 1) {
                        this._panX = e.clientX; this._panY = e.clientY;
                        this._panTx = this.tx; this._panTy = this.ty;
                    }
                },
                onMove(e) {
                    if (!this._punteros.has(e.pointerId)) return;
                    this._punteros.set(e.pointerId, { x: e.clientX, y: e.clientY });
                    if (this._punteros.size >= 2) {
                        const [a, b] = [...this._punteros.values()];
                        const dist = Math.hypot(a.x - b.x, a.y - b.y);
                        if (this._pinchDist > 0) {
                            this.escala = Math.min(this.MAX, Math.max(this.MIN, this._pinchEscala * dist / this._pinchDist));
                            this._limitar();
                        }
                    } else if (this._punteros.size === 1 && this.escala > 1) {
                        this.arrastrando = true;
                        this.tx = this._panTx + (e.clientX - this._panX);
                        this.ty = this._panTy + (e.clientY - this._panY);
                        this._limitar();
                    }
                },
                onUp(e) {
                    this._punteros.delete(e.pointerId);
                    if (this._punteros.size < 2) this._pinchDist = 0;
                    if (this._punteros.size === 1) {
                        const p = [...this._punteros.values()][0];
                        this._panX = p.x; this._panY = p.y; this._panTx = this.tx; this._panTy = this.ty;
                    }
                    if (this._punteros.size === 0) {
                        this.arrastrando = false;
                        if (this.escala <= 1.01) this.resetear();
                    }
                },
                onWheel(e) {
                    const f = this.escala * (1 - e.deltaY * 0.0015);
                    this.escala = Math.min(this.MAX, Math.max(this.MIN, f));
                    if (this.escala <= 1.01) { this.escala = 1; this.tx = 0; this.ty = 0; }
                    this._limitar();
                },
                zoomBoton(dir) {
                    this.escala = Math.min(this.MAX, Math.max(this.MIN, this.escala + dir * 0.6));
                    if (this.escala <= 1.01) { this.escala = 1; this.tx = 0; this.ty = 0; }
                    this._limitar();
                },
                alternar() {
                    if (this.escala > 1.01) { this.escala = 1; this.tx = 0; this.ty = 0; }
                    else { this.escala = 2.5; this._limitar(); }
                },
            }));
        });
    </script>

    @livewireScripts
</body>
</html>

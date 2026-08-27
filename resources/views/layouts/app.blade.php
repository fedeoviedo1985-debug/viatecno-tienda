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
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-white text-tinta font-sans antialiased">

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
                {{-- WhatsApp (reemplaza al teléfono) --}}
                <a href="https://wa.me/{{ \App\Support\Ajustes::get('empresa_whatsapp_link', '5492235300130') }}" target="_blank" rel="noopener"
                   aria-label="Escribinos por WhatsApp"
                   class="inline-flex items-center gap-2 rounded-full bg-[#25D366] hover:bg-[#1ebe5d] text-white font-bold px-3 sm:px-4 py-2 text-sm shadow-sm transition">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 001.51 5.26l-.999 3.648 3.738-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                    <span class="hidden sm:inline">WhatsApp</span>
                </a>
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

    {{-- Menú de categorías (se puede ocultar desde el panel) --}}
    @if (\App\Support\Ajustes::bool('mostrar_menu_categorias', true))
        @include('partials.nav-categorias')
    @endif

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
    @php
        $waLink = \App\Support\Ajustes::get('empresa_whatsapp_link', '5492235300130');
        $ig = \App\Support\Ajustes::get('redes_instagram', 'https://instagram.com/via.tecno');
        $fb = \App\Support\Ajustes::get('redes_facebook', '');
        $horarios = \App\Support\Ajustes::get('empresa_horarios', '');
    @endphp
    <footer class="bg-marca-900 text-marca-100 mt-16">
        <div class="mx-auto max-w-7xl px-4 py-12 grid grid-cols-2 lg:grid-cols-4 gap-8">
            {{-- Marca + contacto --}}
            <div class="col-span-2 lg:col-span-1">
                <img src="/img/isotipo.png" alt="Via Tecno" class="h-12 w-auto bg-white rounded-xl p-1.5">
                <p class="mt-4 text-sm text-marca-200">{{ \App\Support\Ajustes::get('empresa_tagline', 'Tecnología y accesorios. Venta minorista en Mar del Plata, con envíos a todo el país.') }}</p>
                <ul class="mt-4 space-y-1.5 text-sm text-marca-200">
                    <li>📍 {{ \App\Support\Ajustes::get('empresa_direccion', 'Mar del Plata, Bs. As.') }}</li>
                    @if (\App\Support\Ajustes::get('empresa_telefono'))<li>📞 {{ \App\Support\Ajustes::get('empresa_telefono') }}</li>@endif
                    <li>✉️ {{ \App\Support\Ajustes::get('empresa_email', 'viatecno@hotmail.com.ar') }}</li>
                    @if ($horarios)<li>🕒 {{ $horarios }}</li>@endif
                </ul>
                <div class="mt-4 flex items-center gap-3">
                    <a href="https://wa.me/{{ $waLink }}" target="_blank" rel="noopener" aria-label="WhatsApp" class="hover:text-lima-300 transition">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 018.413 3.488 11.824 11.824 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 001.51 5.26l-.999 3.648 3.738-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.71.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                    </a>
                    @if ($ig)<a href="{{ $ig }}" target="_blank" rel="noopener" aria-label="Instagram" class="hover:text-lima-300 transition"><svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.06.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.06.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 01-1.38-.9 3.7 3.7 0 01-.9-1.38c-.16-.42-.36-1.06-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.06-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16zm0 1.62c-3.15 0-3.5.01-4.74.07-1.14.05-1.76.24-2.17.4-.55.21-.94.47-1.35.88-.41.41-.67.8-.88 1.35-.16.41-.35 1.03-.4 2.17-.06 1.24-.07 1.59-.07 4.74s.01 3.5.07 4.74c.05 1.14.24 1.76.4 2.17.21.55.47.94.88 1.35.41.41.8.67 1.35.88.41.16 1.03.35 2.17.4 1.24.06 1.59.07 4.74.07s3.5-.01 4.74-.07c1.14-.05 1.76-.24 2.17-.4.55-.21.94-.47 1.35-.88.41-.41.67-.8.88-1.35.16-.41.35-1.03.4-2.17.06-1.24.07-1.59.07-4.74s-.01-3.5-.07-4.74c-.05-1.14-.24-1.76-.4-2.17a3.6 3.6 0 00-.88-1.35 3.6 3.6 0 00-1.35-.88c-.41-.16-1.03-.35-2.17-.4-1.24-.06-1.59-.07-4.74-.07zm0 2.76a5.46 5.46 0 110 10.92 5.46 5.46 0 010-10.92zm0 9a3.54 3.54 0 100-7.08 3.54 3.54 0 000 7.08zm6.95-9.22a1.28 1.28 0 11-2.55 0 1.28 1.28 0 012.55 0z"/></svg></a>@endif
                    @if ($fb)<a href="{{ $fb }}" target="_blank" rel="noopener" aria-label="Facebook" class="hover:text-lima-300 transition"><svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07c0 6.02 4.39 11.01 10.13 11.93v-8.44H7.08v-3.49h3.05V9.41c0-3.02 1.79-4.69 4.53-4.69 1.31 0 2.69.24 2.69.24v2.97h-1.52c-1.49 0-1.96.93-1.96 1.89v2.25h3.33l-.53 3.49h-2.8V24C19.61 23.08 24 18.09 24 12.07z"/></svg></a>@endif
                </div>
            </div>

            {{-- Atención al cliente --}}
            <div>
                <h3 class="font-display font-semibold text-white">Atención al cliente</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    <li><a href="https://wa.me/{{ $waLink }}" target="_blank" rel="noopener" class="hover:text-lima-300 transition">Contacto / WhatsApp</a></li>
                    <li><a href="/productos" wire:navigate class="hover:text-lima-300 transition">Catálogo</a></li>
                    <li><a href="/#sobre-nosotros" class="hover:text-lima-300 transition">Quiénes somos</a></li>
                    <li><a href="{{ route('devoluciones') }}" class="hover:text-lima-300 transition">Devoluciones</a></li>
                    <li><a href="{{ route('sugerir') }}" class="hover:text-lima-300 transition">Sugerencias</a></li>
                </ul>
            </div>

            {{-- Mi cuenta --}}
            <div>
                <h3 class="font-display font-semibold text-white">Mi cuenta</h3>
                <ul class="mt-4 space-y-2 text-sm">
                    @guest
                        <li><a href="{{ route('login') }}" class="hover:text-lima-300 transition">Iniciar sesión</a></li>
                        <li><a href="{{ route('registro') }}" class="hover:text-lima-300 transition">Crear cuenta</a></li>
                    @else
                        <li><a href="{{ route('mis-pedidos') }}" class="hover:text-lima-300 transition">Mis pedidos</a></li>
                        <li><a href="{{ route('mi-cuenta') }}" class="hover:text-lima-300 transition">Mis datos</a></li>
                        <li><a href="{{ route('cambiar-clave') }}" class="hover:text-lima-300 transition">Cambiar clave</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit" class="hover:text-lima-300 transition">Cerrar sesión</button>
                            </form>
                        </li>
                    @endguest
                    <li><a href="/carrito" class="hover:text-lima-300 transition">Mi carrito</a></li>
                </ul>
            </div>

            {{-- Comprá tranquilo (medios de pago + envíos, reflejan los toggles) --}}
            <div>
                <h3 class="font-display font-semibold text-white">Comprá tranquilo</h3>
                <p class="mt-4 text-xs uppercase tracking-wide text-marca-300">Medios de pago</p>
                <ul class="mt-1.5 space-y-1.5 text-sm">
                    @if (\App\Support\Ajustes::bool('modulo_mercadopago'))<li>💳 Mercado Pago</li>@endif
                    @if (\App\Support\Ajustes::bool('pago_transferencia_activo', true))<li>🏦 Transferencia bancaria</li>@endif
                    @if (\App\Support\Ajustes::bool('pago_efectivo_activo', true))<li>💵 Efectivo / retiro en local</li>@endif
                </ul>
                <p class="mt-4 text-xs uppercase tracking-wide text-marca-300">Envíos</p>
                <ul class="mt-1.5 space-y-1.5 text-sm">
                    @if (\App\Support\Ajustes::bool('envio_domicilio_activo', true))<li>🚚 A todo el país</li>@endif
                    @if (\App\Support\Ajustes::bool('envio_retiro_activo', true))<li>🏬 Retiro en local</li>@endif
                </ul>
            </div>
        </div>
        {{-- Franja LEGAL retail (Res. 424/2020: arrepentimiento con acceso fácil y visible) --}}
        <div class="border-t border-marca-800">
            <div class="mx-auto max-w-7xl px-4 py-4 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-1 text-xs">
                    <a href="{{ route('arrepentimiento') }}" class="font-bold text-lima-300 hover:text-lima-200 transition">↩️ Botón de arrepentimiento</a>
                    <a href="{{ route('terminos') }}" class="text-marca-300 hover:text-white transition">Términos y condiciones</a>
                    <a href="{{ route('privacidad') }}" class="text-marca-300 hover:text-white transition">Política de privacidad</a>
                </div>
                @if ($dataFiscal = \App\Support\Ajustes::get('legal_datafiscal_url'))
                    <a href="{{ $dataFiscal }}" target="_blank" rel="noopener" class="shrink-0" aria-label="Data Fiscal">
                        <img src="http://www.afip.gob.ar/images/f960/DATAWEB.jpg" alt="Data Fiscal" class="h-14 w-auto rounded">
                    </a>
                @endif
            </div>
        </div>
        <div class="border-t border-marca-800">
            <div class="mx-auto max-w-7xl px-4 py-5 text-xs text-marca-300 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>© {{ date('Y') }} Via Tecno — {{ \App\Support\Ajustes::get('empresa_razon_social', 'VIA MI FLOR NATAL SRL') }}@if (\App\Support\Ajustes::get('empresa_cuit')) · CUIT {{ \App\Support\Ajustes::get('empresa_cuit') }}@endif</span>
                <span>Tecnología y accesorios · Mar del Plata, Argentina</span>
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

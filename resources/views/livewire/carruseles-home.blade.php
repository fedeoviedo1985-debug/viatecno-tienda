<div>
    @php
        $secciones = [
            ['clave' => 'nuevos', 'titulo' => 'Nuevos ingresos', 'icono' => '✨', 'items' => $nuevos],
            ['clave' => 'futuros', 'titulo' => 'Ingresos futuros', 'icono' => '🚚', 'items' => $futuros],
            ['clave' => 'destacados', 'titulo' => 'Destacados', 'icono' => '★', 'items' => $destacados],
            ['clave' => 'ofertas', 'titulo' => 'Ofertas', 'icono' => '🏷️', 'items' => $ofertas],
            ['clave' => 'mas_pedidos', 'titulo' => 'Los más pedidos', 'icono' => '🔥', 'items' => $masVendidos],
        ];
    @endphp

    @foreach ($secciones as $sec)
        @if ($sec['items']->isNotEmpty())
            <section class="mx-auto max-w-7xl px-4 py-6">
                <div class="flex items-center justify-between mb-3">
                    {{-- El título lleva a la lista completa de la colección (formato categoría). --}}
                    <a href="{{ route('coleccion', $sec['clave']) }}" wire:navigate
                       class="group font-display text-xl font-bold text-tinta flex items-center gap-2 hover:text-marca-600 transition">
                        <span>{{ $sec['icono'] }}</span> {{ $sec['titulo'] }}
                        <svg class="h-4 w-4 text-gray-300 group-hover:text-marca-500 transition" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                    </a>
                    <a href="{{ route('coleccion', $sec['clave']) }}" wire:navigate class="text-sm font-semibold text-marca-600 hover:underline shrink-0">Ver todo →</a>
                </div>
                {{-- Auto-scroll CONTINUO y suave (requestAnimationFrame, ~0,6px/frame ≈ 36px/s):
                     desplaza de a un pixel, no de a una tarjeta, así no se siente "por fotogramas".
                     SIN scroll-snap (engancharía a la tarjeta y cortaría el deslizamiento). Al
                     llegar a un extremo invierte el sentido (vuelve despacio, sin saltos). Se pausa
                     con mouse/touch/foco. No se gatea por prefers-reduced-motion (Lucas lo quiere
                     siempre activo — 2026-06-19). --}}
                <div class="flex gap-3 sm:gap-4 overflow-x-auto pb-2 -mx-1 px-1" data-carrusel
                     x-data="{
                        raf: null, tt: null, pos: 0, v: 0.6, dir: 1, paused: false,
                        loop() {
                            const el = this.$el;
                            const max = el.scrollWidth - el.clientWidth;
                            if (!this.paused && max > 1) {
                                this.pos += this.v * this.dir;
                                if (this.pos >= max) { this.pos = max; this.dir = -1; }
                                else if (this.pos <= 0) { this.pos = 0; this.dir = 1; }
                                el.scrollLeft = this.pos;
                            }
                            this.raf = requestAnimationFrame(() => this.loop());
                        },
                        arrancar() { this.pos = this.$el.scrollLeft; this.paused = false; if (! this.raf) this.raf = requestAnimationFrame(() => this.loop()); },
                        pausar() { this.paused = true; },
                        frenar() { if (this.raf) { cancelAnimationFrame(this.raf); this.raf = null; } },
                        reanudarLuego() { clearTimeout(this.tt); this.tt = setTimeout(() => this.arrancar(), 4000); }
                     }"
                     x-init="arrancar()"
                     x-on:destroy="frenar()"
                     x-on:mouseenter="pausar()" x-on:mouseleave="arrancar()"
                     x-on:focusin="pausar()"
                     x-on:touchstart.passive="pausar()" x-on:touchend.passive="reanudarLuego()">
                    @foreach ($sec['items'] as $vars)
                        <div class="w-40 sm:w-52 shrink-0">
                            @include('livewire.partials.tarjeta-producto', ['vars' => $vars])
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    {{-- Toast "agregado" (los carruseles también agregan al carrito) --}}
    <div x-data="{ show: false }"
         x-on:agregado.window="show = true; clearTimeout(window.__t); window.__t = setTimeout(() => show = false, 2200)"
         x-show="show" x-cloak x-transition
         class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 flex items-center gap-2 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        <svg class="h-5 w-5 text-lima-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        Agregado al pedido
    </div>
</div>

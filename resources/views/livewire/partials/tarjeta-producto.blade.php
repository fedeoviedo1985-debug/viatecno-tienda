{{-- Tarjeta de producto agrupada (selector de color + cantidades por color).
     Recibe $vars = colección de variantes (productos) del mismo grupo.
     Reutilizada por el catálogo y los carruseles de la home. --}}
@php
    $rep = $vars->first();
@endphp
@if ($rep && \App\Support\SelectorVidrio::activoPara($rep->codigo))
    @include('livewire.partials.tarjeta-vidrio', ['rep' => $rep])
@elseif ($rep)
    @php
        $hayStock  = $vars->contains(fn ($v) => $v->hayStock());
        $waLink    = \App\Support\Ajustes::get('empresa_whatsapp_link', '5492235300130');
        $waTexto   = rawurlencode('Hola! Vi en la web "' . $rep->nombreComercial() . '" (cod. ' . $rep->codigo . ') y figura sin stock. ¿Lo consiguen?');
        $data = $vars->map(fn ($v) => [
            'codigo'    => $v->codigo,
            'stock'     => $v->hayStock(),
            'color'     => $v->colorLabel(),
            'sw'        => $v->swatchCss(),
            'foto'      => $v->fotoUrl(),
            'precio'    => number_format($v->precioVigentePesos(), 0, ',', '.'),
            'precioNum' => $v->precioVigentePesos(),
            'precioAnt' => $v->enOferta() ? number_format($v->precioPesos(), 0, ',', '.') : null,
            'sinImp'    => number_format($v->precioSinImpuestos(), 0, ',', '.'),
        ])->values();
        // Fotos EXTRA del modelo (compartidas por todos los colores del grupo).
        $extras = $rep->fotosExtra()->map(fn ($f) => asset('storage/' . $f->ruta))->values()->all();
    @endphp
    @php $specs = trim((string) $rep->descripcion_tecnica); @endphp
    <div wire:key="grupo-{{ $rep->id }}"
         x-data="{
             open: false,
             ficha: false,
             v: {{ \Illuminate\Support\Js::from($data) }},
             extras: {{ \Illuminate\Support\Js::from($extras) }},
             qty: {},
             sel: null,
             galeria() { return [...new Set([this.fotoActual(), ...this.extras].filter(Boolean))] },
             init() { let d = this.v.find(x => x.stock) || this.v[0] || {}; this.sel = d.codigo },
             comprables() { return this.v.filter(x => x.stock) },
             fotoFallback() { let it = this.v.find(x => x.foto); return it ? it.foto : null },
             fotoActual() { let it = this.v.find(x => x.codigo === this.sel); return (it && it.foto) ? it.foto : this.fotoFallback() },
             unidades() { return this.comprables().reduce((s, it) => s + (parseInt(this.qty[it.codigo]) || 0), 0) },
             total() { return this.comprables().reduce((s, it) => s + ((parseInt(this.qty[it.codigo]) || 0) * it.precioNum), 0) },
             fmt(n) { return n.toLocaleString('es-AR') },
             enviar() {
                 let p = {};
                 this.comprables().forEach(it => { let q = parseInt(this.qty[it.codigo]) || 0; if (q > 0) p[it.codigo] = q });
                 if (!Object.keys(p).length) return;
                 $wire.agregarVarios(p);
                 this.open = false; this.qty = {};
             }
         }"
         class="group flex flex-col rounded-2xl bg-white ring-1 ring-gray-100 hover:ring-marca-200 hover:shadow-lg hover:shadow-marca-900/5 transition overflow-hidden">
        <div class="relative aspect-square grid place-items-center bg-gradient-to-br from-gray-50 to-gray-100 text-5xl overflow-hidden">
            <template x-if="fotoActual()">
                <div class="relative h-full w-full bg-white">
                    <img :src="fotoActual()" alt="{{ $rep->nombreComercial() }}" loading="lazy"
                         @click.stop="$dispatch('zoom-open', { fotos: galeria(), alt: @js($rep->nombreComercial()) })"
                         class="h-full w-full object-contain p-2 transition-opacity duration-150 cursor-zoom-in">
                    <span class="absolute bottom-1.5 right-1.5 h-7 w-7 grid place-items-center rounded-full bg-black/45 text-white pointer-events-none backdrop-blur-sm" title="Ampliar">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 7v3m0 0v3m0-3h3m-3 0h-3M19 10.5a8.5 8.5 0 11-17 0 8.5 8.5 0 0117 0z"/></svg>
                    </span>
                    <span x-show="extras.length" x-cloak class="absolute top-1.5 left-1.5 inline-flex items-center gap-1 rounded-full bg-black/55 text-white text-[10px] font-bold px-2 py-0.5 pointer-events-none backdrop-blur-sm">
                        📷 <span x-text="galeria().length"></span>
                    </span>
                </div>
            </template>
            <template x-if="!fotoActual()">
                <span>{{ $rep->categoriaIcono() }}</span>
            </template>
        </div>
        <div class="flex flex-col flex-1 p-3">
            {{-- Link real (no un modal): es lo que sigue el buscador para llegar al producto. --}}
            <a href="{{ $rep->urlPublica() }}" wire:navigate
               class="text-sm font-semibold text-tinta leading-tight line-clamp-2 hover:text-marca-600 transition"
               title="{{ $rep->nombreComercial() }}">{{ $rep->nombreComercial() }}</a>

            {{-- Colores disponibles. Con varios: swatches + conteo. Con uno solo:
                 swatch + nombre del color (antes no se explicitaba, p.ej. A25 solo Rosa). --}}
            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                <template x-if="v.length > 1">
                    <span class="flex flex-wrap items-center gap-1">
                        <template x-for="item in v" :key="item.codigo">
                            <span class="h-5 w-5 rounded-full border border-black/10 cursor-pointer transition hover:scale-110"
                                  :class="{ 'ring-2 ring-marca-500 ring-offset-1': sel === item.codigo }"
                                  :style="`background:${item.sw}`" :title="item.color"
                                  @mouseenter="sel = item.codigo" @click="sel = item.codigo"></span>
                        </template>
                        <span class="text-[10px] text-gray-400 ml-0.5" x-text="v.length + ' colores'"></span>
                    </span>
                </template>
                <template x-if="v.length === 1 && v[0].color !== 'Único'">
                    <span class="flex items-center gap-1.5">
                        <span class="h-5 w-5 rounded-full border border-black/10" :style="`background:${v[0].sw}`"></span>
                        <span class="text-[11px] text-gray-500" x-text="v[0].color"></span>
                    </span>
                </template>
            </div>

            <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                @if ($hayStock)
                    <span class="inline-flex items-center gap-1 rounded-full bg-lima-50 text-lima-700 text-[10px] font-bold px-2 py-0.5">
                        <span class="h-1.5 w-1.5 rounded-full bg-lima-500"></span> Disponible
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700 text-[10px] font-bold px-2 py-0.5">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Sin stock — consultanos
                    </span>
                @endif
                @if ($specs !== '')
                    <button @click="ficha = true"
                            class="inline-flex items-center gap-1 rounded-full bg-marca-50 text-marca-700 hover:bg-marca-100 text-[10px] font-bold px-2 py-0.5 transition">
                        📋 Ficha técnica
                    </button>
                @endif
            </div>

            <div class="mt-auto pt-3">
                {{-- Retail: precios PÚBLICOS (el login se pide recién al confirmar el pedido) --}}
                <p class="leading-none">
                    <template x-if="v[0].precioAnt"><span class="text-xs text-gray-400 line-through mr-1">$<span x-text="v[0].precioAnt"></span></span></template>
                    <span class="text-lg font-extrabold" :class="v[0].precioAnt ? 'text-amber-600' : 'text-marca-700'">$<span x-text="v[0].precio"></span></span>
                </p>
                <p class="text-[10px] text-gray-400 mt-0.5">Precio sin imp. nac.: $<span x-text="v[0].sinImp"></span></p>
                @if ($hayStock)
                    <button @click="open = true"
                        class="mt-2 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-lima-500 hover:bg-lima-600 active:scale-95 text-white font-bold py-2.5 text-sm shadow-sm shadow-lima-500/30 transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Agregar al pedido
                    </button>
                @else
                    {{-- Agotado: no entra al carrito. Se ofrece la consulta, que es lo que
                         convierte la visita en una venta por WhatsApp. --}}
                    <a href="https://wa.me/{{ $waLink }}?text={{ $waTexto }}" target="_blank" rel="noopener"
                       class="mt-2 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#25D366] hover:bg-[#1da851] active:scale-95 text-white font-bold py-2.5 text-sm shadow-sm transition">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.5 14.4c-.3-.2-1.7-.9-2-1-.3-.1-.5-.2-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.2-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.5-.5c.1-.2.2-.3.3-.5 0-.2 0-.4-.1-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.4.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>
                        Consultar por WhatsApp
                    </a>
                @endif
            </div>
        </div>

        {{-- Ficha técnica (specs del grupo, compartidas por todas las variantes) --}}
        @if ($specs !== '')
        <div x-show="ficha" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center" x-transition.opacity>
            <div @click="ficha = false" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[85vh] flex flex-col"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <div class="flex items-start justify-between p-4 border-b border-gray-100">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-tinta leading-tight truncate">{{ $rep->nombreComercial() }}</h3>
                        <p class="text-xs text-gray-400">Ficha técnica</p>
                    </div>
                    <button @click="ficha = false" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500 shrink-0">✕</button>
                </div>
                <div class="overflow-y-auto p-4">
                    <p class="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ $specs }}</p>
                </div>
            </div>
        </div>
        @endif

        {{-- Panel de cantidades por color --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center" x-transition.opacity>
            <div @click="open = false" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[85vh] flex flex-col"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <div class="flex items-start justify-between p-4 border-b border-gray-100">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-tinta leading-tight truncate">{{ $rep->nombreComercial() }}</h3>
                        <p class="text-xs text-gray-400">Elegí cantidades por color</p>
                    </div>
                    <button @click="open = false" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500 shrink-0">✕</button>
                </div>
                <div class="overflow-y-auto p-4 space-y-2.5">
                    <template x-for="item in v" :key="item.codigo">
                        <div class="flex items-center gap-3" :class="item.stock ? '' : 'opacity-50'">
                            <span class="h-6 w-6 rounded-full border border-black/10 shrink-0" :style="`background:${item.sw}`"></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-tinta truncate" x-text="item.color"></p>
                                <p class="text-[11px] text-gray-400">
                                    <span x-show="item.stock">$<span x-text="item.precio"></span></span>
                                    <span x-show="!item.stock" class="text-amber-600 font-semibold">Sin stock</span>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0" x-show="item.stock">
                                <button type="button" @click="qty[item.codigo] = Math.max(0, (parseInt(qty[item.codigo]) || 0) - 1)" class="h-8 w-8 grid place-items-center rounded-full border-2 border-gray-200 text-tinta text-lg leading-none">−</button>
                                <input type="number" min="0" inputmode="numeric" x-model.number="qty[item.codigo]" placeholder="0"
                                       class="w-12 text-center border-2 border-gray-200 rounded-lg py-1 text-sm outline-none focus:border-marca-400">
                                <button type="button" @click="qty[item.codigo] = (parseInt(qty[item.codigo]) || 0) + 1" class="h-8 w-8 grid place-items-center rounded-full border-2 border-gray-200 text-tinta text-lg leading-none">+</button>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="p-4 border-t border-gray-100">
                    <div class="flex items-center justify-between mb-2 text-sm">
                        <span class="text-gray-500"><span x-text="unidades()"></span> unidades</span>
                        <span class="font-extrabold text-marca-700 text-lg">$<span x-text="fmt(total())"></span></span>
                    </div>
                    <button @click="enviar()" :disabled="unidades() === 0"
                        class="w-full rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold py-3 text-sm transition">
                        Agregar al pedido
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

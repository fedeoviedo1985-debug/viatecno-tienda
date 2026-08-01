{{-- Tarjeta del VIDRIO TEMPLADO genérico (código 1) con selector de modelo.
     El artículo es uno solo (mismo precio); el cliente elige su modelo (Marca → Modelo,
     obligatorio) y viaja como "variante" en el pedido. Ver App\Support\SelectorVidrio. --}}
@php
    $modelos = \App\Support\SelectorVidrio::modelos();
    $foto = $rep->fotoUrl();
    $precio = number_format($rep->precioVigentePesos(), 0, ',', '.');
    $sinImp = number_format($rep->precioSinImpuestos(), 0, ',', '.');
@endphp
<div wire:key="vidrio-{{ $rep->id }}"
     x-data="{
         open: false,
         marcas: {{ \Illuminate\Support\Js::from($modelos) }},
         codigo: @js($rep->codigo),
         fallback: @js(\App\Support\SelectorVidrio::FALLBACK),
         marca: null, modelo: null, q: '', qty: 1,
         modelosDe() {
             if (!this.marca) return [];
             let l = this.marcas[this.marca] || [];
             let q = this.q.trim().toLowerCase();
             return q ? l.filter(m => m.toLowerCase().includes(q)) : l;
         },
         etiqueta() {
             if (this.modelo === this.fallback) return this.fallback;
             return this.modelo ? (this.marca + ' ' + this.modelo) : null;
         },
         elegirMarca(m) { this.marca = m; this.modelo = null; this.q = ''; },
         reset() { this.marca = null; this.modelo = null; this.q = ''; this.qty = 1; },
         enviar() {
             let v = this.etiqueta();
             if (!v) return;
             $wire.agregarModelo(this.codigo, v, this.qty);
             this.open = false; this.reset();
         }
     }"
     class="group flex flex-col rounded-2xl bg-white ring-1 ring-gray-100 hover:ring-marca-200 hover:shadow-lg hover:shadow-marca-900/5 transition overflow-hidden">
    <div class="relative aspect-square grid place-items-center bg-gradient-to-br from-gray-50 to-gray-100 text-5xl overflow-hidden">
        @if ($foto)
            <img src="{{ $foto }}" alt="{{ $rep->nombreComercial() }}" loading="lazy" class="h-full w-full object-contain p-2 bg-white">
        @else
            <span>{{ $rep->categoriaIcono() }}</span>
        @endif
        <span class="absolute top-1.5 left-1.5 inline-flex items-center gap-1 rounded-full bg-marca-600/90 text-white text-[10px] font-bold px-2 py-0.5 pointer-events-none backdrop-blur-sm">
            📱 Elegí tu modelo
        </span>
    </div>
    <div class="flex flex-col flex-1 p-3">
        <p class="text-sm font-semibold text-tinta leading-tight line-clamp-2" title="{{ $rep->nombreComercial() }}">{{ $rep->nombreComercial() }}</p>

        <div class="mt-2 flex items-center gap-1.5 flex-wrap">
            <span class="inline-flex items-center gap-1 rounded-full bg-lima-50 text-lima-700 text-[10px] font-bold px-2 py-0.5">
                <span class="h-1.5 w-1.5 rounded-full bg-lima-500"></span> Disponible
            </span>
            <span class="text-[10px] text-gray-400">Todos los modelos, mismo precio</span>
        </div>

        <div class="mt-auto pt-3">
            <p class="leading-none">
                <span class="text-lg font-extrabold text-marca-700">${{ $precio }}</span>
            </p>
            <p class="text-[10px] text-gray-400 mt-0.5">Precio sin imp. nac.: ${{ $sinImp }}</p>
            <button @click="open = true"
                class="mt-2 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-lima-500 hover:bg-lima-600 active:scale-95 text-white font-bold py-2.5 text-sm shadow-sm shadow-lima-500/30 transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Elegir modelo y agregar
            </button>
        </div>
    </div>

    {{-- Panel selector: Marca → Modelo (obligatorio) --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center" x-transition.opacity>
        <div @click="open = false" class="absolute inset-0 bg-tinta/50"></div>
        <div class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[88vh] flex flex-col"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-8 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
            <div class="flex items-start justify-between p-4 border-b border-gray-100">
                <div class="min-w-0">
                    <h3 class="font-semibold text-tinta leading-tight truncate">{{ $rep->nombreComercial() }}</h3>
                    <p class="text-xs text-gray-400">Elegí la marca y tu modelo</p>
                </div>
                <button @click="open = false" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500 shrink-0">✕</button>
            </div>

            <div class="overflow-y-auto p-4 space-y-4">
                {{-- Paso 1: marca --}}
                <div>
                    <p class="text-xs font-semibold text-gray-500 mb-2"><span class="text-marca-600">1.</span> Marca</p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(lista, m) in marcas" :key="m">
                            <button type="button" @click="elegirMarca(m)"
                                    class="px-3.5 py-2 rounded-full text-sm font-semibold border-2 transition"
                                    :class="marca === m ? 'bg-marca-600 border-marca-600 text-white' : 'bg-gray-50 border-gray-200 text-tinta hover:border-marca-300'"
                                    x-text="m"></button>
                        </template>
                    </div>
                </div>

                {{-- Paso 2: modelo --}}
                <div :class="marca ? '' : 'opacity-40 pointer-events-none'">
                    <p class="text-xs font-semibold text-gray-500 mb-2"><span class="text-marca-600">2.</span> Modelo <span class="text-gray-400" x-show="!marca">(elegí primero la marca)</span></p>
                    <input type="text" x-model="q" placeholder="Buscar tu modelo… (ej. A54)" autocomplete="off"
                           class="w-full text-sm px-3.5 py-2.5 mb-2.5 rounded-xl border-2 border-gray-200 outline-none focus:border-marca-400">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <template x-for="m in modelosDe()" :key="m">
                            <button type="button" @click="modelo = m"
                                    class="px-2.5 py-2.5 rounded-xl text-[13px] font-semibold border-2 text-center transition"
                                    :class="modelo === m ? 'bg-marca-600 border-marca-600 text-white' : 'bg-white border-gray-200 text-tinta hover:border-marca-300 hover:bg-marca-50'"
                                    x-text="m"></button>
                        </template>
                    </div>
                    <p x-show="marca && modelosDe().length === 0" class="text-sm text-gray-400 py-1">Sin coincidencias. Probá "No encuentro mi modelo".</p>
                    <button type="button" @click="modelo = fallback"
                            class="mt-2.5 w-full px-3 py-2.5 rounded-xl text-sm font-semibold border-2 border-dashed transition"
                            :class="modelo === fallback ? 'bg-marca-600 border-marca-600 text-white' : 'border-gray-300 text-gray-500 hover:border-marca-300'">
                        No encuentro mi modelo — que me asesoren 💬
                    </button>
                </div>

                {{-- Elegido --}}
                <div x-show="etiqueta()" x-cloak class="flex items-center gap-2 rounded-xl bg-lima-50 border border-lima-200 px-3.5 py-2.5 text-sm">
                    <span>✅ Elegiste:</span> <b class="text-lima-800" x-text="etiqueta()"></b>
                    <button type="button" @click="reset()" class="ml-auto text-gray-400 hover:text-red-600 text-lg leading-none">✕</button>
                </div>
            </div>

            <div class="p-4 border-t border-gray-100">
                <div class="flex items-center justify-between mb-2.5">
                    <span class="text-sm text-gray-500">Cantidad</span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="h-8 w-8 grid place-items-center rounded-full border-2 border-gray-200 text-tinta text-lg leading-none">−</button>
                        <input type="number" min="1" inputmode="numeric" x-model.number="qty" class="w-12 text-center border-2 border-gray-200 rounded-lg py-1 text-sm outline-none focus:border-marca-400">
                        <button type="button" @click="qty = qty + 1" class="h-8 w-8 grid place-items-center rounded-full border-2 border-gray-200 text-tinta text-lg leading-none">+</button>
                    </div>
                </div>
                <button @click="enviar()" :disabled="!etiqueta()"
                    class="w-full rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold py-3 text-sm transition">
                    <span x-show="etiqueta()">Agregar al pedido</span>
                    <span x-show="!etiqueta()">Elegí tu modelo</span>
                </button>
            </div>
        </div>
    </div>
</div>

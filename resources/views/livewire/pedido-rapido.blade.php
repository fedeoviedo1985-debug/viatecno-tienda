@php
    $precios = $modelos->flatMap(fn ($m) => $m['colores'])->mapWithKeys(fn ($c) => [$c['codigo'] => $c['precio']]);
@endphp
<div class="mx-auto max-w-4xl px-4 py-6"
     x-data="{
        marcaSel: '',
        qty: {},
        precios: {{ \Illuminate\Support\Js::from($precios) }},
        unidades() { return Object.values(this.qty).reduce((s, q) => s + (parseInt(q) || 0), 0) },
        total() { let t = 0; for (const [c, q] of Object.entries(this.qty)) t += (parseInt(q) || 0) * (this.precios[c] || 0); return t },
        fmt(n) { return n.toLocaleString('es-AR') },
        enviar() {
            let p = {};
            for (const [c, q] of Object.entries(this.qty)) { let n = parseInt(q) || 0; if (n > 0) p[c] = n }
            if (!Object.keys(p).length) return;
            $wire.agregarVarios(p);
            this.qty = {};
        }
     }">

    <a href="{{ route('productos') }}?categoria={{ $categoria }}" wire:navigate class="inline-flex items-center gap-1 text-sm text-marca-600 font-semibold hover:underline">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
        Volver
    </a>

    <h1 class="mt-2 font-display text-2xl font-bold text-tinta">{{ $familia }}</h1>
    <p class="text-sm text-gray-500">Tocá un color para verlo en grande, después cargá cantidades por modelo. Sumás todo de una vez.</p>

    {{-- Filtro por marca (cliente, no pierde cantidades) --}}
    @if ($marcas->count() > 1)
        <div class="mt-4 flex flex-wrap gap-2">
            <button @click="marcaSel = ''" :class="marcaSel === '' ? 'bg-marca-600 text-white' : 'bg-white text-tinta ring-1 ring-gray-200'"
                class="rounded-full px-4 py-1.5 text-sm font-bold transition">Todas</button>
            @foreach ($marcas as $m)
                <button @click="marcaSel = '{{ $m['clave'] }}'" :class="marcaSel === '{{ $m['clave'] }}' ? 'bg-marca-600 text-white' : 'bg-white text-tinta ring-1 ring-gray-200'"
                    class="rounded-full px-4 py-1.5 text-sm font-bold transition">{{ $m['label'] }}</button>
            @endforeach
        </div>
    @endif

    {{-- FOTO GRANDE del producto: cambia al elegir un color (swatches de abajo). Es el
         mismo producto para todos los modelos del tipo, así que va una sola foto grande. --}}
    @php $primerColor = $colores->first()['color'] ?? ''; @endphp
    <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-4 flex flex-col items-center"
         x-data="{
            sel: @js($primerColor),
            colores: {{ \Illuminate\Support\Js::from($colores) }},
            fotoFallback() { let c = this.colores.find(x => x.foto); return c ? c.foto : null },
            fotoActual() { let c = this.colores.find(x => x.color === this.sel); return (c && c.foto) ? c.foto : this.fotoFallback() }
         }">
        <div class="relative w-full max-w-[360px] sm:max-w-[460px] aspect-square rounded-2xl bg-gradient-to-br from-gray-50 to-gray-100 grid place-items-center overflow-hidden text-7xl">
            <template x-if="fotoActual()">
                <div class="relative h-full w-full bg-white">
                    <img :src="fotoActual()" alt="{{ $familia }}" loading="lazy"
                         @click="$dispatch('zoom-open', { src: fotoActual(), alt: @js($familia) })"
                         class="h-full w-full object-contain p-4 transition-opacity duration-150 cursor-zoom-in">
                    <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full bg-black/55 text-white text-[11px] font-medium px-2 py-1 pointer-events-none backdrop-blur-sm">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 7v3m0 0v3m0-3h3m-3 0h-3M19 10.5a8.5 8.5 0 11-17 0 8.5 8.5 0 0117 0z"/></svg>
                        Ampliar
                    </span>
                </div>
            </template>
            <template x-if="!fotoActual()">
                <span>{{ $iconoFamilia }}</span>
            </template>
        </div>
        @if ($colores->count() > 1 || $primerColor !== 'Único')
            <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                <template x-for="c in colores" :key="c.color">
                    <button type="button" @click="sel = c.color" @mouseenter="sel = c.color"
                            class="h-8 w-8 rounded-full border border-black/10 cursor-pointer transition hover:scale-110"
                            :class="{ 'ring-2 ring-marca-500 ring-offset-1': sel === c.color }"
                            :style="`background:${c.sw}`" :title="c.color"></button>
                </template>
            </div>
            <p class="mt-1.5 text-sm font-medium text-gray-600" x-text="sel"></p>
        @endif
    </div>

    {{-- Lista de modelos: compacta, sin foto por fila (la foto grande está arriba). --}}
    <div class="mt-5 space-y-2 pb-28">
        @foreach ($modelos as $modelo)
            <div x-show="marcaSel === '' || marcaSel === '{{ $modelo['marca'] }}'"
                 class="rounded-xl bg-white ring-1 ring-gray-100 px-3 py-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold text-tinta text-sm">{{ $modelo['label'] }}</p>
                    <p class="text-sm font-bold text-marca-700">${{ $modelo['colores'][0]['precioFmt'] }}</p>
                </div>

                    <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-2">
                        @foreach ($modelo['colores'] as $c)
                            <div class="flex items-center gap-1.5">
                                @if ($modelo['colores']->count() > 1 || $c['color'] !== 'Único')
                                    <span class="h-4 w-4 rounded-full border border-black/10 shrink-0" style="background:{{ $c['sw'] }}" title="{{ $c['color'] }}"></span>
                                    <span class="text-xs text-gray-500">{{ $c['color'] }}</span>
                                @endif
                                @if ($c['stock'])
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="qty['{{ $c['codigo'] }}'] = Math.max(0, (parseInt(qty['{{ $c['codigo'] }}']) || 0) - 1)" class="h-7 w-7 grid place-items-center rounded-full border-2 border-gray-200 text-tinta text-lg leading-none">−</button>
                                    <input type="number" min="0" inputmode="numeric" x-model.number="qty['{{ $c['codigo'] }}']" placeholder="0"
                                           class="w-12 text-center border-2 border-gray-200 rounded-lg py-1 text-sm outline-none focus:border-marca-400">
                                    <button type="button" @click="qty['{{ $c['codigo'] }}'] = (parseInt(qty['{{ $c['codigo'] }}']) || 0) + 1" class="h-7 w-7 grid place-items-center rounded-full border-2 border-gray-200 text-tinta text-lg leading-none">+</button>
                                </div>
                                @else
                                    {{-- Agotado: se muestra igual (vidriera) pero no se puede pedir. --}}
                                    <a href="https://wa.me/{{ \App\Support\Ajustes::get('empresa_whatsapp_link', '5492235300130') }}?text={{ rawurlencode('Hola! Vi en la web ' . $modelo['label'] . ' ' . $c['color'] . ' (cod. ' . $c['codigo'] . ') y figura sin stock. ¿Lo consiguen?') }}"
                                       target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700 hover:bg-amber-100 text-[11px] font-bold px-2.5 py-1 transition">
                                        Sin stock — consultar
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
            </div>
        @endforeach
    </div>

    {{-- Footer fijo: agregar todo --}}
    <div x-show="unidades() > 0" x-cloak x-transition
         class="fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-gray-200">
        <div class="mx-auto max-w-4xl px-4 py-3 flex items-center justify-between gap-3">
            <div class="text-sm">
                <span class="font-bold text-tinta"><span x-text="unidades()"></span> unidades</span>
                <span class="text-gray-400"> · </span>
                <span class="font-extrabold text-marca-700">$<span x-text="fmt(total())"></span></span>
            </div>
            <button @click="enviar()"
                class="rounded-xl bg-lima-500 hover:bg-lima-600 active:scale-95 text-white font-bold px-6 py-3 text-sm shadow-sm shadow-lima-500/30 transition">
                Agregar todo al pedido
            </button>
        </div>
    </div>

    {{-- Toast --}}
    <div x-data="{ show: false }"
         x-on:agregado.window="show = true; clearTimeout(window.__t); window.__t = setTimeout(() => show = false, 2200)"
         x-show="show" x-cloak x-transition
         class="fixed bottom-20 left-1/2 -translate-x-1/2 z-50 flex items-center gap-2 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        <svg class="h-5 w-5 text-lima-400" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
        Agregado al pedido
    </div>
</div>

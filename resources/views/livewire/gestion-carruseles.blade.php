<div class="mx-auto max-w-4xl px-4 py-6">
    <h1 class="font-display text-2xl font-bold text-tinta">Carruseles de la página principal</h1>
    <p class="text-sm text-gray-500">Activá o desactivá cada carrusel, ajustá sus criterios y asigná productos a mano.</p>

    {{-- ===== Config de cada carrusel ===== --}}
    <div class="mt-5 rounded-2xl bg-white ring-1 ring-gray-100 p-5 space-y-4">
        @php
            $toggles = [
                ['nuevosActivo', '✨ Nuevos ingresos', 'Automático: lo que ingresó hace poco (+ los que fijes a mano).'],
                ['futurosActivo', '🚚 Ingresos futuros', 'Automático: artículos marcados "en camino". No se llena hasta que algo venga.'],
                ['destacadosActivo', '★ Destacados', 'Manual: los que marques como destacados.'],
                ['ofertasActivo', '🏷️ Ofertas', 'Manual: los que tengan un precio de oferta cargado.'],
                ['masPedidosActivo', '🔥 Los más pedidos', 'Automático según las ventas.'],
            ];
        @endphp

        @foreach ($toggles as [$prop, $titulo, $ayuda])
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" wire:model="{{ $prop }}" class="mt-1 h-5 w-5 rounded border-gray-300 text-lima-600 focus:ring-lima-500">
                <span class="flex-1">
                    <span class="block font-semibold text-tinta text-sm">{{ $titulo }}</span>
                    <span class="block text-xs text-gray-400">{{ $ayuda }}</span>
                </span>
            </label>
        @endforeach

        <div class="grid sm:grid-cols-2 gap-3 pt-2 border-t border-gray-100">
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">"Nuevos ingresos": últimos cuántos días</label>
                <input type="number" min="1" max="3650" wire:model="nuevosDias" class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                <p class="mt-1 text-[11px] {{ $nuevosReales > 0 ? 'text-gray-400' : 'text-amber-600' }}">
                    Hoy {{ $nuevosReales }} artículo(s) entran por fecha en esa ventana.{{ $nuevosReales === 0 ? ' Subí los días o asigná a mano abajo.' : '' }}
                </p>
                @error('nuevosDias') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-500 mb-1">"Los más pedidos": ranking según</label>
                <select wire:model="masPedidosOrigen" class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                    <option value="ambos">Ventas de Tango + pedidos web</option>
                    <option value="tango">Solo ventas de Tango</option>
                    <option value="web">Solo pedidos web</option>
                </select>
            </div>
        </div>

        <div>
            <button wire:click="guardar" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-5 py-2.5 text-sm transition">Guardar configuración</button>
        </div>
    </div>

    {{-- ===== Asignación manual ===== --}}
    <div class="mt-6 rounded-2xl bg-white ring-1 ring-gray-100 p-5">
        <h2 class="font-bold text-tinta">Asignar productos a mano</h2>
        <p class="text-xs text-gray-400 mb-3">Buscá un producto y marcá si va en Destacados / Nuevos / Ofertas. Para Ofertas, cargá el precio rebajado (USD).</p>

        <input type="text" wire:model.live.debounce.400ms="busca" placeholder="Buscar por nombre o código…"
               class="w-full rounded-xl border-2 border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-marca-400">

        <div class="mt-3 divide-y divide-gray-100">
            @forelse ($productos as $p)
                <div wire:key="prod-{{ $p->id }}" class="py-3 flex flex-wrap items-center gap-2 justify-between">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-tinta leading-tight">{{ $p->nombreComercial() }}</p>
                        <p class="text-[11px] text-gray-400">Cód. {{ $p->codigo }} · US$ {{ rtrim(rtrim(number_format($p->precio_usd, 2, '.', ''), '0'), '.') }}</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button wire:click="toggleFlag({{ $p->id }}, 'destacado')" title="Destacado"
                            class="text-lg {{ $p->destacado ? 'text-lima-500' : 'text-gray-300 hover:text-gray-400' }}">{{ $p->destacado ? '★' : '☆' }}</button>
                        <button wire:click="toggleFlag({{ $p->id }}, 'nuevo')"
                            class="text-[10px] font-bold rounded-full px-2 py-0.5 {{ $p->nuevo ? 'bg-lima-100 text-lima-700' : 'bg-gray-100 text-gray-400 hover:text-gray-600' }}">Nuevo</button>
                        <button wire:click="toggleFlag({{ $p->id }}, 'oferta')"
                            class="text-[10px] font-bold rounded-full px-2 py-0.5 {{ $p->oferta ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-400 hover:text-gray-600' }}">Oferta</button>
                        <input type="number" step="0.01" min="0" placeholder="of. US$" value="{{ $p->precio_oferta_usd ? rtrim(rtrim(number_format($p->precio_oferta_usd, 2, '.', ''), '0'), '.') : '' }}"
                               wire:change="setPrecioOferta({{ $p->id }}, $event.target.value)"
                               class="w-20 rounded-lg border-2 {{ $p->enOferta() ? 'border-amber-300' : 'border-gray-200' }} px-2 py-1 text-xs outline-none focus:border-marca-400">
                    </div>
                </div>
            @empty
                <p class="text-center text-gray-400 py-6 text-sm">{{ mb_strlen(trim($busca)) >= 2 ? 'Sin resultados.' : 'Escribí para buscar un producto.' }}</p>
            @endforelse
        </div>
    </div>

    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1800)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">Guardado ✓</div>
</div>

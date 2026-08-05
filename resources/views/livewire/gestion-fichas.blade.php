<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Fichas técnicas</h1>
            <p class="text-xs text-gray-400 mt-0.5">La ficha se comparte entre todas las variantes (colores) del modelo. Se muestra en el botón "📋 Ficha técnica" de la tienda.</p>
        </div>
        <div class="flex items-center gap-2">
            <input type="search" wire:model.live.debounce.400ms="busqueda" placeholder="Buscar código o modelo…"
                class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400 w-56">
            <select wire:model.live="filtro" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                <option value="">Todos</option>
                <option value="prioridad">Con foto y sin ficha</option>
                <option value="sin_ficha">Sin ficha</option>
                <option value="con_ficha">Con ficha</option>
                <option value="manuales">Editadas a mano</option>
            </select>
        </div>
    </div>

    <div wire:loading.delay class="mt-2 text-xs text-marca-600">Actualizando…</div>

    <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-3 py-2">Foto</th>
                    <th class="text-left font-semibold px-3 py-2">Modelo</th>
                    <th class="text-center font-semibold px-3 py-2">Variantes</th>
                    <th class="text-center font-semibold px-3 py-2">Ficha</th>
                    <th class="text-left font-semibold px-3 py-2">Fuente</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($grupos as $g)
                    @php($rep = $reps[$g->rep_id] ?? null)
                    @continue(! $rep)
                    <tr wire:key="ficha-{{ md5($g->gkey) }}" class="hover:bg-gray-50/50 {{ $g->publicado ? '' : 'opacity-50' }}">
                        <td class="px-3 py-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 grid place-items-center overflow-hidden">
                                @if ($rep->fotoUrl())
                                    <img src="{{ $rep->fotoUrl() }}" alt="" class="h-full w-full object-contain bg-white">
                                @else
                                    <span class="text-lg">{{ $rep->categoriaIcono() }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <p class="font-semibold text-tinta">{{ $rep->nombreComercial() }}</p>
                            <p class="text-[11px] text-gray-400">{{ $rep->codigo }} · {{ $rep->rubro }}</p>
                        </td>
                        <td class="px-3 py-2 text-center text-gray-500">{{ $g->variantes }}</td>
                        <td class="px-3 py-2 text-center whitespace-nowrap">
                            @if ($g->con_ficha)
                                <span class="text-[10px] font-bold rounded-full px-2 py-0.5 bg-lima-100 text-lima-700">Con ficha</span>
                                @if ($g->manual)
                                    <span class="ml-0.5 text-[10px] text-marca-500" title="Editada a mano: el investigador automático no la pisa">📌</span>
                                @endif
                            @else
                                <span class="text-[10px] font-bold rounded-full px-2 py-0.5 bg-gray-100 text-gray-400">Sin ficha</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 max-w-[180px]">
                            @if ($rep->spec_fuente)
                                <a href="{{ $rep->spec_fuente }}" target="_blank" rel="noopener" class="text-xs text-marca-600 hover:underline block truncate">{{ parse_url($rep->spec_fuente, PHP_URL_HOST) ?: $rep->spec_fuente }}</a>
                            @else
                                <span class="text-xs text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <button wire:click="editar({{ json_encode($g->gkey) }})"
                                class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-1.5 text-xs transition">
                                {{ $g->con_ficha ? 'Editar' : 'Crear ficha' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-8 text-center text-sm text-gray-400">No hay modelos para este filtro.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $grupos->links() }}</div>

    {{-- Modal de edición --}}
    @if ($grupoEditando !== null)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <div class="min-w-0">
                        <h3 class="font-bold text-tinta">Ficha técnica</h3>
                        <p class="text-xs text-gray-400 truncate">{{ $grupoEditando }}</p>
                    </div>
                    <button wire:click="cerrar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500 shrink-0">✕</button>
                </div>
                <div class="p-4 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Nombre comercial</label>
                        <input type="text" wire:model="eTitulo" placeholder="ej. JBL Flip 6"
                            class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        <p class="mt-1 text-[11px] text-gray-400">Se aplica a todas las variantes del modelo. Vacío = nombre automático.</p>
                        @error('eTitulo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Especificaciones</label>
                        <textarea wire:model="eSpecs" rows="10" placeholder="• Tipo de producto: …&#10;• Conectividad: …&#10;• Batería: …"
                            class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400 font-mono"></textarea>
                        <p class="mt-1 text-[11px] text-gray-400">Un renglón por atributo, empezando con "• ". Es lo que ve el cliente en la tienda.</p>
                        @error('eSpecs') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Fuente <span class="font-normal text-gray-400">— opcional</span></label>
                        <input type="url" wire:model="eFuente" placeholder="https://…"
                            class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('eFuente') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="eManual" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-marca-600 focus:ring-marca-400">
                        <span class="text-[12px] text-gray-600"><span class="font-semibold text-tinta">Ficha manual</span> — el investigador automático no la pisa. Destildá para que futuras investigaciones puedan actualizarla.</span>
                    </label>
                </div>
                <div class="p-4 border-t border-gray-100 flex items-center justify-between gap-2">
                    <button wire:click="borrarFicha" wire:confirm="¿Borrar la ficha de este modelo? Vuelve a la cola del investigador automático."
                        class="rounded-xl border-2 border-red-200 text-red-600 hover:bg-red-50 font-bold px-4 py-2 text-sm transition">Borrar ficha</button>
                    <div class="flex gap-2">
                        <button wire:click="cerrar" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                        <button wire:click="guardar" wire:loading.attr="disabled" class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-5 py-2 text-sm transition">Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Toast --}}
    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 2000)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Guardado ✓
    </div>
</div>

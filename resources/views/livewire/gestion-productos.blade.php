<div class="mx-auto max-w-6xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <h1 class="font-display text-2xl font-bold text-tinta">Productos</h1>
            <a href="{{ route('gestion.costos') }}" class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-1.5 text-xs transition">Importar costos</a>
        </div>
        <div class="flex items-center gap-2">
            <input type="search" wire:model.live.debounce.400ms="busqueda" placeholder="Buscar código o modelo…"
                class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400 w-56">
            <select wire:model.live="filtro" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                <option value="">Todos</option>
                <option value="sin_foto">Sin foto</option>
                <option value="inactivos">Despublicados</option>
                <option value="destacados">Destacados</option>
                <option value="sin_stock">Sin stock</option>
            </select>
        </div>
    </div>

    <div wire:loading.delay class="mt-2 text-xs text-marca-600">Actualizando…</div>

    <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-3 py-2">Foto</th>
                    <th class="text-left font-semibold px-3 py-2">Código</th>
                    <th class="text-left font-semibold px-3 py-2">Producto</th>
                    @can('ver-precios')<th class="text-right font-semibold px-3 py-2">Precio</th>@endcan
                    <th class="text-center font-semibold px-3 py-2">Stock</th>
                    <th class="text-center font-semibold px-3 py-2">Publicado</th>
                    <th class="text-center font-semibold px-3 py-2">Destacado</th>
                    <th class="text-center font-semibold px-3 py-2">Nuevo</th>
                    <th class="text-center font-semibold px-3 py-2">Oferta</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($productos as $p)
                    <tr wire:key="prod-{{ $p->id }}" class="hover:bg-gray-50/50">
                        <td class="px-3 py-2">
                            <div class="h-10 w-10 rounded-lg bg-gray-100 grid place-items-center overflow-hidden">
                                @if ($p->fotoUrl())
                                    <img src="{{ $p->fotoUrl() }}" alt="" class="h-full w-full object-contain bg-white">
                                @else
                                    <span class="text-lg">{{ $p->categoriaIcono() }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-2 font-mono text-xs text-gray-500">{{ $p->codigo }}</td>
                        <td class="px-3 py-2">
                            <p class="font-semibold text-tinta">{{ $p->nombreComercial() }}</p>
                            <p class="text-[11px] text-gray-400">{{ $p->color ? $p->colorLabel() : '' }} · {{ $p->rubro }}</p>
                        </td>
                        @can('ver-precios')<td class="px-3 py-2 text-right font-semibold whitespace-nowrap">${{ number_format($p->precioPesos(), 0, ',', '.') }}</td>@endcan
                        <td class="px-3 py-2 text-center">
                            <select @change="$wire.cambiarDisponibilidad({{ $p->id }}, $event.target.value)"
                                title="{{ $p->disp_fijada ? 'Fijado a mano' : 'Según el último catálogo' }}"
                                class="rounded-lg border-2 px-2 py-1 text-xs outline-none cursor-pointer {{ $p->disponibilidad === 'disponible' ? 'border-lima-300 text-lima-700 bg-lima-50' : 'border-gray-200 text-gray-500' }}">
                                <option value="disponible" @selected($p->disponibilidad === 'disponible')>Disponible</option>
                                <option value="en_camino" @selected($p->disponibilidad === 'en_camino')>En camino</option>
                                <option value="sin_stock" @selected($p->disponibilidad === 'sin_stock')>Sin stock</option>
                            </select>
                            @if ($p->disp_fijada)
                                <span class="ml-0.5 text-[10px] text-marca-500" title="Fijado a mano (no lo pisa el catálogo)">📌</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button wire:click="toggleActivo({{ $p->id }})"
                                class="inline-flex h-6 w-11 items-center rounded-full transition {{ $p->activo ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                                <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                            </button>
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button wire:click="toggleDestacado({{ $p->id }})" title="Destacado"
                                class="text-xl {{ $p->destacado ? 'text-lima-500' : 'text-gray-300 hover:text-gray-400' }}">
                                {{ $p->destacado ? '★' : '☆' }}
                            </button>
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button wire:click="toggleNuevo({{ $p->id }})" title="Nuevo ingreso"
                                class="text-[10px] font-bold rounded-full px-2 py-0.5 {{ $p->nuevo ? 'bg-lima-100 text-lima-700' : 'bg-gray-100 text-gray-400 hover:text-gray-600' }}">Nuevo</button>
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button wire:click="toggleOferta({{ $p->id }})" title="En oferta"
                                class="text-[10px] font-bold rounded-full px-2 py-0.5 {{ $p->oferta ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-400 hover:text-gray-600' }}">Oferta</button>
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <button wire:click="abrirFotos({{ $p->id }})" title="Fotos del modelo (galería compartida por los colores)"
                                class="rounded-lg border-2 border-gray-200 text-gray-600 hover:bg-gray-50 font-bold px-2.5 py-1.5 text-xs transition">📷</button>
                            <button wire:click="editar({{ $p->id }})" class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-1.5 text-xs transition">Editar</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $productos->links() }}</div>

    {{-- Modal de edición --}}
    @if ($editandoId)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta">Editar producto</h3>
                    <button wire:click="cerrar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Nombre comercial</label>
                        <input type="text" wire:model="eNombre" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        <p class="mt-1 text-[11px] text-gray-400">Si lo dejás como está, se usa el nombre automático.</p>
                        @error('eNombre') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @can('ver-precios')
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Precio ($ final, con IVA)</label>
                        <input type="number" step="1" min="0" wire:model="ePrecioPesos" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        <p class="mt-1 text-[11px] text-gray-400">Precio de venta en pesos. Por defecto se sincroniza con Tango; tildá "Precio fijo" abajo si querés fijarlo a mano.</p>
                        @error('ePrecioPesos') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <label class="mt-2 flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" wire:model="ePrecioFijo" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-marca-600 focus:ring-marca-400">
                            <span class="text-[12px] text-gray-600"><span class="font-semibold text-tinta">Precio fijo</span> — no dejar que el sync de Tango lo pise. Destildá para volver al precio de Tango.</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Costo (USD) <span class="font-normal text-gray-400">— para rentabilidad</span></label>
                        <input type="number" step="0.0001" min="0" wire:model="eCostoUsd" placeholder="opcional" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('eCostoUsd') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @endcan
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Foto</label>
                        <input type="file" wire:model="foto" accept="image/*" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
                        <div wire:loading wire:target="foto" class="mt-1 text-xs text-marca-600">Subiendo…</div>
                        @error('foto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($foto)
                            <img src="{{ $foto->temporaryUrl() }}" class="mt-2 h-24 w-24 rounded-lg object-cover ring-1 ring-gray-200">
                        @endif
                    </div>
                </div>
                <div class="p-4 border-t border-gray-100 flex justify-end gap-2">
                    <button wire:click="cerrar" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                    <button wire:click="guardar" wire:loading.attr="disabled" class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-5 py-2 text-sm transition">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: galería de fotos del MODELO (extra, compartidas por todos los colores del grupo) --}}
    @if ($fotosId)
        @php($pFotos = \App\Models\Producto::find($fotosId))
        @php($extras = $pFotos ? $pFotos->fotosExtra() : collect())
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrarFotos" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <div class="min-w-0">
                        <h3 class="font-bold text-tinta truncate">Fotos del modelo</h3>
                        <p class="text-xs text-gray-400 truncate">{{ $pFotos?->nombreComercial() }} — se ven en TODOS los colores</p>
                    </div>
                    <button wire:click="cerrarFotos" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500 shrink-0">✕</button>
                </div>
                <div class="p-4 space-y-4">
                    <p class="text-xs text-gray-500">La <strong>portada</strong> de cada color es su foto de color (eso no cambia). Acá sumás fotos <strong>extra</strong> (ángulos, packaging, detalle) que aparecen en la galería de todos los colores de este modelo.</p>

                    @if ($extras->isNotEmpty())
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($extras as $f)
                                <div class="relative group" wire:key="gf-{{ $f->id }}">
                                    <img src="{{ asset('storage/'.$f->ruta) }}" class="aspect-square w-full rounded-lg object-cover ring-1 ring-gray-200">
                                    <button wire:click="quitarFotoModelo({{ $f->id }})" wire:confirm="¿Borrar esta foto de la galería?"
                                        class="absolute top-1 right-1 h-6 w-6 grid place-items-center rounded-full bg-black/55 text-white opacity-0 group-hover:opacity-100 transition" title="Borrar">✕</button>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-400 text-center py-3">Todavía no hay fotos extra para este modelo.</p>
                    @endif

                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Agregar una foto</label>
                        <input type="file" wire:model="nuevaFotoModelo" accept="image/*" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
                        <div wire:loading wire:target="nuevaFotoModelo" class="mt-1 text-xs text-marca-600">Subiendo…</div>
                        @error('nuevaFotoModelo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($nuevaFotoModelo)
                            <div class="mt-2 flex items-center gap-3">
                                <img src="{{ $nuevaFotoModelo->temporaryUrl() }}" class="h-20 w-20 rounded-lg object-cover ring-1 ring-gray-200">
                                <button wire:click="agregarFotoModelo" wire:loading.attr="disabled" wire:target="agregarFotoModelo,nuevaFotoModelo"
                                    class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-4 py-2 text-sm">Agregar a la galería</button>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="p-4 border-t border-gray-100 flex justify-end">
                    <button wire:click="cerrarFotos" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Listo</button>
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

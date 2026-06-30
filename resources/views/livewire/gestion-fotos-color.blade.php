<div class="mx-auto max-w-5xl px-4 py-8"
     x-data="{ ok: false, aviso: '' }"
     x-on:guardado.window="ok = true; setTimeout(() => ok = false, 2000)"
     x-on:aviso.window="aviso = $event.detail.mensaje; setTimeout(() => aviso = '', 3800)">

    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Fotos por color</h1>
            <p class="text-sm text-gray-500">Subí una foto por color y se reusa en todos los modelos de ese tipo. En la tienda la foto cambia al elegir el color.</p>
        </div>
        <div x-show="ok" x-cloak x-transition class="rounded-lg bg-lima-50 text-lima-700 text-sm font-semibold px-3 py-2">✓ Guardado</div>
    </div>

    <div x-show="aviso" x-cloak x-transition x-text="aviso"
         class="fixed bottom-5 left-1/2 -translate-x-1/2 z-[70] rounded-full bg-tinta text-white text-sm font-semibold px-5 py-3 shadow-xl"></div>

    @if ($rubro === '')
        {{-- Paso 1: elegir el tipo (rubro) --}}
        <div class="mt-6">
            <input type="text" wire:model.live.debounce.300ms="busqueda" placeholder="Buscar tipo (ej. silicona, vidrio, cable, agenda…)"
                   class="w-full rounded-xl border-2 border-gray-200 px-4 py-2.5 text-sm outline-none focus:border-marca-400">
        </div>
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
            @forelse ($rubros as $r)
                <button wire:click="elegirRubro(@js($r->rubro))" wire:key="rubro-{{ \Illuminate\Support\Str::slug($r->rubro) }}"
                        class="text-left rounded-xl bg-white ring-1 ring-gray-100 hover:ring-marca-200 hover:shadow-sm px-4 py-3 transition">
                    <p class="font-semibold text-tinta text-sm">{{ \Illuminate\Support\Str::title(mb_strtolower($r->rubro)) }}</p>
                    <p class="text-[11px] text-gray-400">{{ \App\Support\Categoria::label($r->categoria) }}</p>
                </button>
            @empty
                <p class="text-gray-500 text-sm col-span-full">No hay tipos que coincidan con la búsqueda.</p>
            @endforelse
        </div>
    @else
        {{-- Paso 2: cargar fotos del tipo elegido --}}
        <button wire:click="elegirRubro('')" class="mt-6 inline-flex items-center gap-1 text-sm text-marca-600 font-semibold hover:underline">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
            Volver a los tipos
        </button>
        <h2 class="mt-2 font-display text-xl font-bold text-tinta">{{ \Illuminate\Support\Str::title(mb_strtolower($rubro)) }}</h2>

        {{-- Nivel TIPO: una foto por color, cubre todos los modelos --}}
        <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <div class="flex items-start justify-between gap-3">
                <p class="font-semibold text-tinta text-sm">Fotos del tipo <span class="font-normal text-gray-400">— se aplican a TODOS los modelos de “{{ \Illuminate\Support\Str::title(mb_strtolower($rubro)) }}” en ese color</span></p>
                <span wire:loading wire:target="generarVariantes" class="shrink-0 text-xs text-marca-600 font-semibold">✨ Generando…</span>
            </div>
            <p class="mt-1 text-xs text-gray-400">💡 ¿Ya subiste la foto de un color? Tocá <strong>✨ Generar otras</strong> en esa foto para crear las de los demás colores recoloreando esa misma imagen. Revisás y aprobás antes de publicar. No aplica a negro/blanco.</p>
            <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach ($coloresRubro as $c)
                    @php $ruta = $lib['|' . $c['color']] ?? null; $esGen = isset($gen['|' . $c['color']]); @endphp
                    <div wire:key="rub-{{ $c['codigo'] }}" class="rounded-xl ring-1 ring-gray-100 p-3 flex flex-col items-center gap-2 text-center">
                        <div class="relative h-20 w-20 rounded-lg bg-gray-50 grid place-items-center overflow-hidden ring-1 ring-gray-100">
                            @if ($ruta)
                                <img src="{{ asset('storage/' . $ruta) }}" alt="{{ $c['color'] }}" class="h-full w-full object-cover">
                                @if ($esGen)
                                    <span class="absolute top-1 left-1 rounded bg-marca-600/90 text-white text-[9px] font-bold px-1 py-0.5 leading-none" title="Generada por recolor — revisá que esté bien">auto</span>
                                @endif
                            @else
                                <span class="h-7 w-7 rounded-full border border-black/10" style="background:{{ $c['sw'] }}"></span>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="h-3.5 w-3.5 rounded-full border border-black/10" style="background:{{ $c['sw'] }}"></span>
                            <span class="text-xs font-medium text-tinta">{{ $c['color'] }}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button wire:click="abrirRubro(@js($c['codigo']))" class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-2.5 py-1 text-[11px] transition">{{ $ruta ? 'Cambiar' : 'Subir' }}</button>
                            @if ($ruta)
                                <button wire:click="quitarRubro(@js($c['codigo']))" wire:confirm="¿Quitar esta foto?" class="rounded-lg border-2 border-red-100 text-red-600 hover:bg-red-50 font-bold px-2 py-1 text-[11px] transition">✕</button>
                            @endif
                        </div>
                        @if ($ruta)
                            <div class="flex items-center gap-1">
                                <button wire:click="abrirEditor(@js($c['codigo']))"
                                        class="inline-flex items-center gap-1 rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 font-bold px-2 py-1 text-[10px] transition" title="Quitar fondo, recortar/centrar o realzar esta foto">
                                    ✏️ Editar
                                </button>
                                <button wire:click="generarVariantes(@js($c['codigo']))" wire:loading.attr="disabled" wire:target="generarVariantes"
                                        class="inline-flex items-center gap-1 rounded-lg bg-marca-50 text-marca-700 hover:bg-marca-100 disabled:opacity-50 font-bold px-2 py-1 text-[10px] transition" title="Generar las fotos de los demás colores a partir de esta">
                                    ✨ Generar otras
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Nivel MODELO: foto puntual por modelo (p.ej. cables, que son distintos) --}}
        @if ($grupos->count() > 1)
            <div class="mt-4" x-data="{ abierto: false }">
                <button @click="abierto = !abierto" class="flex items-center gap-2 text-sm font-semibold text-marca-700">
                    <svg class="h-4 w-4 transition" :class="abierto && 'rotate-90'" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                    Fotos por modelo específico ({{ $grupos->count() }} modelos)
                </button>
                <p class="text-xs text-gray-400 ml-6">Solo si un modelo necesita su propia foto (ej. cables distintos del mismo rubro). La foto del modelo le gana a la del tipo.</p>

                <div x-show="abierto" x-cloak class="mt-3 space-y-3">
                    @foreach ($grupos as $g)
                        <div wire:key="grp-{{ \Illuminate\Support\Str::slug($g['grupo']) }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-3">
                            <p class="font-semibold text-tinta text-sm">{{ $g['label'] }}</p>
                            <div class="mt-2 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2">
                                @foreach ($g['colores'] as $c)
                                    @php $ruta = $lib[$g['grupo'] . '|' . $c['color']] ?? null; @endphp
                                    <div wire:key="grp-{{ $c['codigo'] }}" class="rounded-lg ring-1 ring-gray-100 p-2 flex flex-col items-center gap-1.5 text-center">
                                        <div class="h-14 w-14 rounded-md bg-gray-50 grid place-items-center overflow-hidden ring-1 ring-gray-100">
                                            @if ($ruta)
                                                <img src="{{ asset('storage/' . $ruta) }}" alt="{{ $c['color'] }}" class="h-full w-full object-cover">
                                            @else
                                                <span class="h-5 w-5 rounded-full border border-black/10" style="background:{{ $c['sw'] }}"></span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-gray-600 truncate w-full">{{ $c['color'] }}</span>
                                        <div class="flex items-center gap-1">
                                            <button wire:click="abrirGrupo(@js($c['codigo']))" class="rounded border border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-2 py-0.5 text-[10px] transition">{{ $ruta ? 'Cambiar' : 'Subir' }}</button>
                                            @if ($ruta)
                                                <button wire:click="quitarGrupo(@js($c['codigo']))" wire:confirm="¿Quitar?" class="rounded border border-red-100 text-red-600 hover:bg-red-50 font-bold px-1.5 py-0.5 text-[10px] transition">✕</button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    {{-- Modal de carga --}}
    @if ($mColor !== '')
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta text-sm">Foto · {{ $mLabel }}</h3>
                    <button wire:click="cerrar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 space-y-3">
                    <p class="text-xs text-gray-500">
                        @if ($mGrupo === '')
                            Esta foto se usa en <strong>todos los modelos</strong> de “{{ \Illuminate\Support\Str::title(mb_strtolower($rubro)) }}” en color <strong>{{ $mColor }}</strong>.
                        @else
                            Esta foto es <strong>solo para este modelo</strong> en color <strong>{{ $mColor }}</strong> (le gana a la del tipo).
                        @endif
                    </p>
                    <input type="file" wire:model="foto" accept="image/*" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
                    <p class="text-[11px] text-gray-400">Se optimiza sola (WebP, máx 1600px).</p>
                    <div wire:loading wire:target="foto" class="text-xs text-marca-600">Subiendo…</div>
                    @error('foto') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @if ($foto)
                        <img src="{{ $foto->temporaryUrl() }}" alt="" class="h-32 w-32 rounded-lg object-cover ring-1 ring-gray-100">
                    @endif
                    <div class="flex justify-end gap-2 pt-1">
                        <button wire:click="cerrar" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                        <button wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar,foto" :disabled="!$wire.foto"
                                class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-40 text-white font-bold px-4 py-2 text-sm transition">Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal de APROBACIÓN de variantes recoloreadas (preview antes de publicar) --}}
    @if (count($previews) > 0)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cancelarVariantes" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl max-h-[88vh] flex flex-col">
                <div class="flex items-start justify-between p-4 border-b border-gray-100">
                    <div>
                        <h3 class="font-bold text-tinta text-sm">Variantes generadas desde “{{ $baseColor }}”</h3>
                        <p class="text-xs text-gray-400">Revisá cada una y destildá las que no convenzan. Se publican solo las marcadas.</p>
                    </div>
                    <button wire:click="cancelarVariantes" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500 shrink-0">✕</button>
                </div>
                <div class="overflow-y-auto p-4 grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach ($previews as $i => $pv)
                        <div wire:key="pv-{{ $i }}" class="rounded-xl ring-1 ring-gray-100 p-2 flex flex-col items-center gap-1.5 text-center">
                            <img src="{{ asset('storage/' . $pv['ruta']) }}" alt="{{ $pv['color'] }}" class="h-28 w-28 rounded-lg object-cover ring-1 ring-gray-100">
                            <div class="flex items-center gap-1.5">
                                <span class="h-3.5 w-3.5 rounded-full border border-black/10" style="background:{{ $pv['sw'] }}"></span>
                                <span class="text-xs font-medium text-tinta">{{ $pv['color'] }}</span>
                            </div>
                            <label class="flex items-center gap-1.5 text-[11px] text-gray-600 cursor-pointer">
                                <input type="checkbox" wire:model="previews.{{ $i }}.aprobar" class="rounded border-gray-300 text-lima-500 focus:ring-lima-400">
                                Publicar
                            </label>
                        </div>
                    @endforeach
                </div>
                <div class="p-4 border-t border-gray-100 flex items-center justify-between gap-3">
                    <p class="text-[11px] text-gray-400">Son fotos <strong>recoloreadas</strong> (no reales). Quedan marcadas como <strong>auto</strong>.</p>
                    <div class="flex gap-2 shrink-0">
                        <button wire:click="cancelarVariantes" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                        <button wire:click="confirmarVariantes" wire:loading.attr="disabled" wire:target="confirmarVariantes"
                                class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-40 text-white font-bold px-4 py-2 text-sm transition">Guardar seleccionadas</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Editor de foto: fondo / recortar-centrar / realzar (software, no destructivo) --}}
    @if ($edColor !== '')
        @php $checker = 'background-color:#f3f4f6;background-image:linear-gradient(45deg,#e5e7eb 25%,transparent 25%,transparent 75%,#e5e7eb 75%),linear-gradient(45deg,#e5e7eb 25%,transparent 25%,transparent 75%,#e5e7eb 75%);background-size:16px 16px;background-position:0 0,8px 8px;'; @endphp
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrarEditor" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl max-h-[90vh] flex flex-col">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta text-sm">Editar foto · {{ $edColor }}</h3>
                    <button wire:click="cerrarEditor" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>

                <div class="overflow-y-auto p-4 space-y-4">
                    {{-- Antes / Después --}}
                    <div class="grid grid-cols-2 gap-3">
                        <div class="text-center">
                            <p class="text-[11px] font-semibold text-gray-400 mb-1">Antes</p>
                            <div class="rounded-xl ring-1 ring-gray-100 overflow-hidden" style="{{ $checker }}">
                                <img src="{{ asset('storage/' . $edOriginal) }}" alt="" class="w-full aspect-square object-contain">
                            </div>
                        </div>
                        <div class="text-center">
                            <p class="text-[11px] font-semibold text-marca-500 mb-1">Después</p>
                            <div class="rounded-xl ring-1 ring-gray-100 overflow-hidden grid place-items-center aspect-square" style="{{ $checker }}">
                                @if ($edPreview !== '')
                                    <img src="{{ asset('storage/' . $edPreview) }}" alt="" class="w-full h-full object-contain" wire:key="edprev-{{ $edPreview }}">
                                @else
                                    <span class="text-xs text-gray-400 px-3">Elegí opciones y tocá <strong>Previsualizar</strong></span>
                                @endif
                                <div wire:loading wire:target="previsualizarEdicion" class="col-start-1 row-start-1 self-end mb-2 text-xs text-marca-600 font-semibold bg-white/80 rounded px-2 py-0.5">Procesando…</div>
                            </div>
                        </div>
                    </div>

                    {{-- Controles --}}
                    <div class="space-y-3">
                        <div>
                            <p class="text-xs font-semibold text-tinta mb-1.5">Fondo</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach (['no' => 'Dejar como está', 'blanco' => 'Blanco puro', 'transparente' => 'Sin fondo (transparente)'] as $val => $lbl)
                                    <label class="inline-flex items-center gap-1.5 rounded-lg ring-1 ring-gray-200 px-3 py-1.5 text-xs cursor-pointer has-[:checked]:ring-marca-400 has-[:checked]:bg-marca-50">
                                        <input type="radio" wire:model="edFondo" value="{{ $val }}" class="text-marca-500 focus:ring-marca-400">
                                        {{ $lbl }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-4">
                            <label class="inline-flex items-center gap-2 text-sm text-tinta cursor-pointer">
                                <input type="checkbox" wire:model="edEncuadrar" class="rounded border-gray-300 text-marca-500 focus:ring-marca-400"> Recortar y centrar
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm text-tinta cursor-pointer">
                                <input type="checkbox" wire:model="edRealzar" class="rounded border-gray-300 text-marca-500 focus:ring-marca-400"> Realzar (color y nitidez)
                            </label>
                        </div>
                        <button wire:click="previsualizarEdicion" wire:loading.attr="disabled" wire:target="previsualizarEdicion"
                                class="rounded-xl border-2 border-marca-200 text-marca-700 hover:bg-marca-50 disabled:opacity-50 font-bold px-4 py-2 text-sm transition">
                            Previsualizar
                        </button>
                        <p class="text-[11px] text-gray-400">Software, sin IA. El quita-fondos funciona mejor con fotos sobre fondo claro; para fondos difíciles puede no quedar perfecto (por eso previsualizás). Si cambiás opciones, volvé a previsualizar.</p>
                    </div>
                </div>

                <div class="p-4 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button wire:click="cerrarEditor" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                    <button wire:click="guardarEdicion" @if ($edPreview === '') disabled @endif wire:loading.attr="disabled" wire:target="guardarEdicion"
                            class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-40 text-white font-bold px-4 py-2 text-sm transition">Guardar</button>
                </div>
            </div>
        </div>
    @endif
</div>

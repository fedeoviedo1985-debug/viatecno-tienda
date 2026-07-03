<div class="mx-auto max-w-3xl px-4 py-6"
     x-data="{ ok: false }"
     x-on:guardado.window="ok = true; clearTimeout(window.__o); window.__o = setTimeout(() => ok = false, 2500)">

    <div class="flex items-center justify-between gap-3">
        <h1 class="font-display text-xl font-bold text-tinta">Contenido del sitio</h1>
        <span x-show="ok" x-cloak x-transition class="text-sm font-semibold text-lima-700">✓ Guardado</span>
    </div>
    <p class="mt-1 text-sm text-gray-500">Editá los datos y textos de la web. Los cambios se ven al instante.</p>

    <form wire:submit="guardar" class="mt-6 space-y-6">
        @foreach ($grupos as $grupo => $ajustes)
            <section class="rounded-2xl bg-white ring-1 ring-gray-100 p-5">
                <h2 class="font-display font-semibold text-tinta">{{ $titulosGrupo[$grupo] ?? ucfirst($grupo) }}</h2>
                <div class="mt-4 space-y-4">
                    @foreach ($ajustes as $a)
                        <div>
                            @if ($a->tipo === 'bool')
                                <label class="flex items-center justify-between gap-3 cursor-pointer">
                                    <span>
                                        <span class="block text-sm font-semibold text-tinta">{{ $a->etiqueta }}</span>
                                        @if ($a->ayuda)<span class="block text-xs text-gray-400">{{ $a->ayuda }}</span>@endif
                                    </span>
                                    <input type="checkbox" wire:model="valores.{{ $a->clave }}" value="1"
                                           class="h-5 w-9 shrink-0 appearance-none rounded-full bg-gray-300 checked:bg-lima-500 relative cursor-pointer transition
                                                  before:content-[''] before:absolute before:top-0.5 before:left-0.5 before:h-4 before:w-4 before:rounded-full before:bg-white before:transition checked:before:translate-x-4">
                                </label>
                            @elseif ($a->tipo === 'imagen')
                                <label class="block text-sm font-semibold text-tinta">{{ $a->etiqueta }}</label>
                                @if ($a->ayuda)<p class="text-xs text-gray-400 mb-1">{{ $a->ayuda }}</p>@endif
                                <div class="mt-1 flex items-center gap-3">
                                    @if (isset($fotos[$a->clave]) && $fotos[$a->clave])
                                        <img src="{{ $fotos[$a->clave]->temporaryUrl() }}" class="h-16 w-24 rounded-lg object-cover ring-1 ring-gray-200">
                                    @elseif (! empty($valores[$a->clave]))
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($valores[$a->clave]) }}" class="h-16 w-24 rounded-lg object-cover ring-1 ring-gray-200">
                                    @endif
                                    <div>
                                        <input type="file" wire:model="fotos.{{ $a->clave }}" accept="image/*"
                                               class="block text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-1.5 file:text-marca-700 file:font-semibold">
                                        <div wire:loading wire:target="fotos.{{ $a->clave }}" class="text-xs text-marca-600 mt-1">Subiendo…</div>
                                        @if (! empty($valores[$a->clave]))
                                            <button type="button" wire:click="quitarImagen('{{ $a->clave }}')" class="text-xs text-red-600 hover:underline mt-1">Quitar imagen</button>
                                        @endif
                                    </div>
                                </div>
                                @error('fotos.' . $a->clave) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @elseif ($a->tipo === 'secret')
                                <label for="aj-{{ $a->clave }}" class="block text-sm font-semibold text-tinta">{{ $a->etiqueta }}</label>
                                @if ($a->ayuda)<p class="text-xs text-gray-400 mb-1">{{ $a->ayuda }}</p>@endif
                                <div x-data="{ show: false }" class="mt-1 relative">
                                    <input :type="show ? 'text' : 'password'" id="aj-{{ $a->clave }}" wire:model="valores.{{ $a->clave }}" autocomplete="off"
                                           class="w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 pl-3 pr-16 py-2 text-sm outline-none transition font-mono">
                                    <button type="button" @click="show = !show"
                                            class="absolute right-2 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-400 hover:text-marca-600"
                                            x-text="show ? 'Ocultar' : 'Ver'"></button>
                                </div>
                            @else
                                <label for="aj-{{ $a->clave }}" class="block text-sm font-semibold text-tinta">{{ $a->etiqueta }}</label>
                                @if ($a->ayuda)<p class="text-xs text-gray-400 mb-1">{{ $a->ayuda }}</p>@endif
                                @if ($a->tipo === 'textarea')
                                    <textarea id="aj-{{ $a->clave }}" wire:model="valores.{{ $a->clave }}" rows="2"
                                              class="mt-1 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 px-3 py-2 text-sm outline-none transition"></textarea>
                                @else
                                    <input id="aj-{{ $a->clave }}" type="text" wire:model="valores.{{ $a->clave }}"
                                           class="mt-1 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 px-3 py-2 text-sm outline-none transition">
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="sticky bottom-4 flex justify-end">
            <button type="submit"
                    class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-6 py-3 text-sm shadow-md shadow-lima-500/30 transition"
                    wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">Guardar cambios</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </button>
        </div>
    </form>
</div>

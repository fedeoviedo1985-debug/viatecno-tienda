<div class="mx-auto max-w-4xl px-4 py-8"
     x-data="{ ok: false }" x-on:guardado.window="ok = true; setTimeout(() => ok = false, 2000)">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Banners del inicio</h1>
            <p class="text-sm text-gray-500">Imágenes del carrusel principal. Si no hay ninguno activo, se usa el diseño por defecto.</p>
        </div>
        <button wire:click="crear" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2.5 text-sm transition">+ Nuevo banner</button>
    </div>

    @if ($banners->isEmpty())
        <p class="mt-10 text-center text-gray-500">Todavía no hay banners. Creá el primero con “+ Nuevo banner”.</p>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($banners as $i => $b)
                <div wire:key="banner-{{ $b->id }}" class="flex items-center gap-4 rounded-2xl bg-white ring-1 ring-gray-100 p-3">
                    <div class="h-16 w-28 shrink-0 rounded-lg bg-gray-100 grid place-items-center overflow-hidden">
                        @if ($b->imagenUrl())
                            <img src="{{ $b->imagenUrl() }}" alt="" class="h-full w-full object-cover">
                        @else
                            <span class="text-2xl text-gray-300">🖼️</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-tinta truncate">{{ $b->titulo ?: '(sin título)' }}</p>
                        <p class="text-xs text-gray-400 truncate">{{ $b->subtitulo }}@if ($b->link) · {{ $b->link }}@endif</p>
                        @unless ($b->imagen)<p class="text-[11px] text-amber-600 mt-0.5">⚠ Falta la imagen</p>@endunless
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button wire:click="mover({{ $b->id }}, -1)" @disabled($loop->first) class="h-8 w-8 grid place-items-center rounded-lg border-2 border-gray-200 text-gray-500 disabled:opacity-30">↑</button>
                        <button wire:click="mover({{ $b->id }}, 1)" @disabled($loop->last) class="h-8 w-8 grid place-items-center rounded-lg border-2 border-gray-200 text-gray-500 disabled:opacity-30">↓</button>
                        <button wire:click="toggleActivo({{ $b->id }})" title="Activo"
                            class="inline-flex h-6 w-11 items-center rounded-full transition {{ $b->activo ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                            <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                        </button>
                        <button wire:click="editar({{ $b->id }})" class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-1.5 text-xs transition">Editar</button>
                        <button wire:click="eliminar({{ $b->id }})" wire:confirm="¿Borrar este banner?" class="rounded-lg border-2 border-red-100 text-red-600 hover:bg-red-50 font-bold px-2.5 py-1.5 text-xs transition">✕</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal de edición --}}
    @if ($editandoId)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta">Editar banner</h3>
                    <button wire:click="cerrar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Imagen</label>
                        <input type="file" wire:model="foto" accept="image/*" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
                        <p class="mt-1 text-[11px] text-gray-400">Se optimiza sola (WebP). Ideal apaisada, ~1200×600.</p>
                        <div wire:loading wire:target="foto" class="mt-1 text-xs text-marca-600">Subiendo…</div>
                        @error('foto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($foto)
                            <img src="{{ $foto->temporaryUrl() }}" class="mt-2 h-28 w-full rounded-lg object-cover ring-1 ring-gray-200">
                        @endif
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Título</label>
                        <input type="text" wire:model="eTitulo" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Subtítulo</label>
                        <input type="text" wire:model="eSubtitulo" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Link (opcional)</label>
                        <input type="text" wire:model="eLink" placeholder="/productos" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                    </div>
                </div>
                <div class="p-4 border-t border-gray-100 flex justify-end gap-2">
                    <button wire:click="cerrar" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                    <button wire:click="guardar" wire:loading.attr="disabled" class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-5 py-2 text-sm transition">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    <div x-show="ok" x-cloak x-transition class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">Guardado ✓</div>
</div>

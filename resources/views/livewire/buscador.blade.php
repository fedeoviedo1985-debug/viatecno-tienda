<form wire:submit="ir" role="search" x-data="{ open: false }" @click.outside="open = false"
      class="relative flex-1 max-w-2xl mx-auto">
    <div class="relative">
        <svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
        <input wire:model.live.debounce.300ms="q" type="search" autocomplete="off"
            @focus="open = true" x-on:keydown.escape="open = false"
            placeholder="Buscá por modelo o código… ej: Samsung A06"
            class="w-full rounded-full border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 pl-11 pr-11 py-2.5 text-sm outline-none transition">
        <div wire:loading wire:target="q" class="absolute right-4 top-1/2 -translate-y-1/2">
            <svg class="animate-spin h-5 w-5 text-marca-500" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.4 0 0 5.4 0 12h4z"/></svg>
        </div>
    </div>

    {{-- Preview / autocompletado: flota por encima de la página --}}
    @if (strlen(trim($q)) >= 2)
        <div x-show="open" x-transition x-cloak
             class="absolute left-0 right-0 top-full mt-2 z-[60] overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-gray-200">
            @forelse ($this->sugerencias as $s)
                <button type="button" wire:click="seleccionar({{ $s->id }})" @click="open = false"
                        class="flex w-full items-center gap-3 px-4 py-2.5 text-left hover:bg-marca-50 border-b border-gray-50 last:border-0">
                    @if ($s->fotoUrl())
                        <img src="{{ $s->fotoUrl() }}" alt="" class="h-9 w-9 rounded-lg object-contain bg-white ring-1 ring-gray-100 shrink-0">
                    @else
                        <span class="h-9 w-9 rounded-lg bg-gray-100 grid place-items-center text-gray-400 shrink-0">📦</span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm text-tinta">{{ $s->nombreComercial() }}</span>
                        <span class="block font-mono text-[11px] text-gray-400">{{ $s->codigo }}</span>
                    </span>
                    @auth('web')
                        <span class="text-sm font-bold text-marca-700 whitespace-nowrap">${{ number_format($s->precioPesos(), 0, ',', '.') }}</span>
                    @endauth
                </button>
            @empty
                <div class="px-4 py-3 text-sm text-gray-500">Sin resultados para “{{ $q }}”.</div>
            @endforelse

            <button type="submit" class="block w-full bg-gray-50 px-4 py-2.5 text-center text-xs font-bold text-marca-700 hover:bg-marca-50">
                Ver todos los resultados de “{{ $q }}” →
            </button>
        </div>
    @endif
</form>

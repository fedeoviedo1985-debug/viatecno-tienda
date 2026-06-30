<div class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-display text-lg font-bold text-tinta">Importar productos</h2>
            <p class="text-sm text-gray-500">Descargá la plantilla, completala y subila. Crea los productos nuevos y actualiza los existentes (por código).</p>
        </div>
        <a href="{{ route('gestion.productos.plantilla') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-2 text-sm transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
            Descargar plantilla
        </a>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-3">
        <input type="file" wire:model="archivo" accept=".xlsx,.xls,.csv,.txt"
               class="block text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
        <button wire:click="importar" wire:loading.attr="disabled" wire:target="importar,archivo"
                @disabled(! $archivo)
                class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-5 py-2 text-sm transition">
            Importar
        </button>
        <span wire:loading wire:target="importar,archivo" class="text-sm text-marca-600">Procesando…</span>
    </div>
    @error('archivo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

    @if ($resultado)
        <div class="mt-4 rounded-xl bg-gray-50 ring-1 ring-gray-100 p-3 text-sm">
            <p class="text-tinta">
                Leídos: <strong>{{ $resultado['leidos'] }}</strong> ·
                Creados: <strong class="text-lima-700">{{ $resultado['creados'] }}</strong> ·
                Actualizados: <strong class="text-marca-700">{{ $resultado['actualizados'] }}</strong>
            </p>
            @if (! empty($resultado['errores']))
                <div class="mt-2 text-amber-800">
                    <p class="font-semibold">Filas salteadas:</p>
                    <ul class="list-disc list-inside text-xs">
                        @foreach ($resultado['errores'] as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
</div>

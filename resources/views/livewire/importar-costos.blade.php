<div class="mx-auto max-w-2xl px-4 py-8">
    <a href="{{ route('gestion.productos') }}" class="text-sm text-marca-600 hover:underline">← Volver a Productos</a>
    <h1 class="mt-2 font-display text-2xl font-bold text-tinta">Importar costos</h1>
    <p class="text-sm text-gray-500">Subí un Excel o CSV con dos columnas: <strong>código</strong> y <strong>costo en USD</strong>. Actualiza el costo de los productos que coincidan.</p>

    <div class="mt-5 rounded-2xl bg-white ring-1 ring-gray-100 p-5">
        <div class="rounded-xl bg-gray-50 p-3 text-xs text-gray-500 mb-4">
            <p class="font-semibold text-gray-600 mb-1">Formato esperado</p>
            <table class="w-full">
                <tr class="text-gray-400"><td>Columna A</td><td>Columna B</td></tr>
                <tr><td class="font-mono">AAD001</td><td class="font-mono">1.36</td></tr>
                <tr><td class="font-mono">AAD002</td><td class="font-mono">2,10</td></tr>
            </table>
            <p class="mt-1">Si la primera fila es un encabezado, se ignora automáticamente.</p>
        </div>

        <label class="block text-sm font-semibold text-tinta mb-1">Archivo (.xlsx, .xls o .csv)</label>
        <input type="file" wire:model="archivo" accept=".xlsx,.xls,.csv"
            class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
        <div wire:loading wire:target="archivo" class="mt-1 text-xs text-marca-600">Subiendo…</div>
        @error('archivo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

        <button wire:click="importar" wire:loading.attr="disabled" wire:target="importar,archivo" @disabled(! $archivo)
            class="mt-4 w-full rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold py-2.5 text-sm transition">
            <span wire:loading.remove wire:target="importar">Importar costos</span>
            <span wire:loading wire:target="importar">Procesando…</span>
        </button>
    </div>

    @if ($resultado)
        <div class="mt-4 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-5">
            <p class="font-bold text-tinta">Importación lista ✓</p>
            <ul class="mt-2 text-sm text-gray-700 space-y-1">
                <li><strong class="text-lima-700">{{ $resultado['actualizados'] }}</strong> productos actualizados</li>
                <li>{{ $resultado['leidos'] }} filas con costo leídas</li>
                @if ($resultado['sin_match'] > 0)
                    <li class="text-amber-700">{{ $resultado['sin_match'] }} códigos sin coincidencia en el catálogo
                        @if ($resultado['ejemplos']) <span class="text-xs text-gray-500">(ej: {{ implode(', ', $resultado['ejemplos']) }}…)</span> @endif
                    </li>
                @endif
            </ul>
        </div>
    @endif
</div>

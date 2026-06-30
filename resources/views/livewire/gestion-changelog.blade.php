<div class="mx-auto max-w-3xl px-4 py-8">
    @php $color = ['nuevo' => 'bg-lima-100 text-lima-800', 'mejora' => 'bg-marca-100 text-marca-700', 'arreglo' => 'bg-amber-100 text-amber-800']; @endphp

    <div>
        <h1 class="font-display text-2xl font-bold text-tinta">Novedades del sistema</h1>
        <p class="text-sm text-gray-500">El registro de todo lo que se fue construyendo (solo lectura).</p>
    </div>

    <div class="mt-6 space-y-3">
        @forelse ($entradas as $e)
            <div wire:key="cl-{{ $e->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $color[$e->tipo] ?? 'bg-gray-100 text-gray-600' }}">{{ \App\Models\Changelog::TIPOS[$e->tipo] ?? $e->tipo }}</span>
                        <span class="text-[11px] text-gray-400">{{ $e->fecha->format('d/m/Y H:i') }} hs</span>
                    </div>
                    <h2 class="mt-1 font-bold text-tinta">{{ $e->titulo }}</h2>
                    @if ($e->descripcion)<p class="text-sm text-gray-600 mt-0.5 leading-relaxed">{{ $e->descripcion }}</p>@endif
                </div>
            </div>
        @empty
            <p class="text-center text-gray-400 py-12">Todavía no hay novedades cargadas.</p>
        @endforelse
    </div>
</div>

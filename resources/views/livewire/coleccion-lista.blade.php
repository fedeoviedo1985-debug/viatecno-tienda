<div class="mx-auto max-w-7xl px-4 py-8">
    <div class="flex items-center justify-between gap-3 mb-5">
        <h1 class="font-display text-2xl font-bold text-tinta flex items-center gap-2">
            <span>{{ $icono }}</span> {{ $titulo }}
            @if ($total > 0)<span class="text-sm font-normal text-gray-400">({{ $total }})</span>@endif
        </h1>
        <a href="{{ route('productos') }}" wire:navigate class="shrink-0 text-sm font-semibold text-marca-600 hover:underline">← Volver al catálogo</a>
    </div>

    @if ($items->isEmpty())
        <div class="py-20 text-center">
            <p class="text-5xl">🗂️</p>
            <p class="mt-4 text-lg font-semibold text-tinta">No hay productos en esta sección por ahora.</p>
            <a href="{{ route('productos') }}" wire:navigate class="mt-5 inline-block rounded-full bg-lima-500 hover:bg-lima-600 text-white font-bold px-6 py-2.5 text-sm transition">Ver catálogo</a>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
            @foreach ($items as $vars)
                @include('livewire.partials.tarjeta-producto', ['vars' => $vars])
            @endforeach
        </div>
        <div class="mt-8">{{ $paginador->links() }}</div>
    @endif
</div>

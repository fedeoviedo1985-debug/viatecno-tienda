<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-xl shadow-marca-900/5 ring-1 ring-gray-100 p-8">
        <div class="text-center">
            <span class="inline-grid place-items-center h-12 w-12 rounded-full bg-lima-100 text-lima-600 mx-auto">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
            </span>
            <h1 class="mt-5 font-display text-2xl font-bold text-tinta">Creá tu contraseña</h1>
            <p class="mt-1 text-sm text-gray-500">Por seguridad, elegí una contraseña nueva para reemplazar tu CUIT.</p>
        </div>

        {{-- El form tiene action+method+csrf nativos: si Livewire está vivo, wire:submit
             intercepta y usa el componente; si el JS no cargó (assets rotos), el navegador
             hace el POST tradicional al controller y el cliente igual cambia su clave. --}}
        <form wire:submit="guardar" method="POST" action="{{ route('cambiar-clave.store') }}" class="mt-8 space-y-5">
            @csrf
            <div>
                <label for="nueva" class="block text-sm font-semibold text-tinta">Nueva contraseña</label>
                <input wire:model="nueva" name="nueva" id="nueva" type="password" autocomplete="new-password" autofocus
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                @error('nueva') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1.5 text-xs text-gray-400">Mínimo 8 caracteres.</p>
            </div>

            <div>
                <label for="repetir" class="block text-sm font-semibold text-tinta">Repetir contraseña</label>
                <input wire:model="repetir" name="repetir" id="repetir" type="password" autocomplete="new-password"
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                @error('repetir') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold py-3 shadow-md shadow-lima-500/30 transition disabled:opacity-60"
                wire:loading.attr="disabled" wire:target="guardar">
                <span wire:loading.remove wire:target="guardar">Guardar y continuar</span>
                <span wire:loading wire:target="guardar">Guardando…</span>
            </button>
        </form>
    </div>
</div>

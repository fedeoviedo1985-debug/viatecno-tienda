<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-xl shadow-marca-900/5 ring-1 ring-gray-100 p-8">
        <div class="text-center">
            <img src="/img/logo.png" alt="Via Tecno" class="h-12 w-auto mx-auto">
            <h1 class="mt-6 font-display text-2xl font-bold text-tinta">Crear contraseña nueva</h1>
        </div>

        @if ($listo)
            <div class="mt-8 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-5 text-center">
                <p class="text-3xl">✅</p>
                <p class="mt-2 font-bold text-tinta">¡Contraseña actualizada!</p>
                <p class="mt-1 text-sm text-gray-600">Ya podés ingresar con tu nueva contraseña.</p>
                <a href="{{ route('login') }}" wire:navigate class="mt-4 inline-block rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-6 py-2.5 text-sm transition">Ir al ingreso</a>
            </div>
        @else
            <form wire:submit="restablecer" class="mt-8 space-y-5">
                <div>
                    <label for="password" class="block text-sm font-semibold text-tinta">Contraseña nueva</label>
                    <input wire:model="password" id="password" type="password" autocomplete="new-password" placeholder="Mínimo 8 caracteres"
                        class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                    @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-tinta">Repetir contraseña</label>
                    <input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password"
                        class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="restablecer"
                    class="w-full rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold py-3 shadow-md shadow-lima-500/30 transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="restablecer">Guardar contraseña</span>
                    <span wire:loading wire:target="restablecer">Guardando…</span>
                </button>
            </form>
        @endif
    </div>

    <p class="mt-6 text-center text-xs text-gray-400">
        <a href="{{ route('login') }}" wire:navigate class="hover:text-marca-600 transition">← Volver al ingreso</a>
    </p>
</div>

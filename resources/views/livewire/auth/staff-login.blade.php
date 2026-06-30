<div class="mx-auto max-w-sm px-4 py-16">
    <div class="rounded-2xl bg-white ring-1 ring-gray-100 shadow-sm p-6">
        <h1 class="font-display text-xl font-bold text-tinta">Acceso interno</h1>
        <p class="text-sm text-gray-500 mt-1">Panel de gestión de pedidos (personal Via Tecno).</p>

        <form wire:submit="login" class="mt-6 space-y-4">
            <div>
                <label class="block text-sm font-semibold text-tinta mb-1">Email</label>
                <input type="email" wire:model="email" autocomplete="username"
                    class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold text-tinta mb-1">Contraseña</label>
                <input type="password" wire:model="password" autocomplete="current-password"
                    class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled"
                class="w-full rounded-xl bg-marca-600 hover:bg-marca-700 disabled:opacity-50 text-white font-bold py-2.5 text-sm transition">
                Ingresar
            </button>
        </form>
    </div>
</div>

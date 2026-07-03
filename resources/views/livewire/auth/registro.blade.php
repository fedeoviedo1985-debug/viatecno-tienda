<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-xl shadow-marca-900/5 ring-1 ring-gray-100 p-8">
        <div class="text-center">
            <img src="/img/logo.png" alt="Via Tecno" class="h-12 w-auto mx-auto">
            <h1 class="mt-6 font-display text-2xl font-bold text-tinta">Creá tu cuenta</h1>
            <p class="mt-1 text-sm text-gray-500">En un minuto: para enviar pedidos y seguir tus compras.</p>
        </div>

        <form wire:submit="registrar" class="mt-8 space-y-5">
            <div>
                <label for="nombre" class="block text-sm font-semibold text-tinta">Nombre y apellido</label>
                <input wire:model="nombre" id="nombre" type="text" autocomplete="name" autofocus
                    placeholder="Ej: Ana Pérez"
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                @error('nombre') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-tinta">Email</label>
                <input wire:model="email" id="email" type="email" autocomplete="email"
                    placeholder="tu@email.com"
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                @error('email') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="reg-password" class="block text-sm font-semibold text-tinta">Contraseña</label>
                <input wire:model="password" id="reg-password" type="password" autocomplete="new-password"
                    placeholder="Mínimo 8 caracteres"
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="reg-password2" class="block text-sm font-semibold text-tinta">Repetí la contraseña</label>
                <input wire:model="password_confirmation" id="reg-password2" type="password" autocomplete="new-password"
                    placeholder="La misma de arriba"
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold py-3 shadow-md shadow-lima-500/30 transition disabled:opacity-60"
                wire:loading.attr="disabled" wire:target="registrar">
                <span wire:loading.remove wire:target="registrar">Crear cuenta</span>
                <span wire:loading wire:target="registrar">Creando tu cuenta…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            ¿Ya tenés cuenta?
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-marca-600 hover:underline">Iniciá sesión</a>
        </p>
    </div>

    <p class="mt-6 text-center text-xs text-gray-400">
        <a href="{{ route('home') }}" wire:navigate class="hover:text-marca-600 transition">← Volver al inicio</a>
    </p>
</div>

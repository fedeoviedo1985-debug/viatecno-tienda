<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-xl shadow-marca-900/5 ring-1 ring-gray-100 p-8">
        <div class="text-center">
            <img src="/img/logo.png" alt="Via Tecno" class="h-12 w-auto mx-auto">
            <h1 class="mt-6 font-display text-2xl font-bold text-tinta">Ingresá a tu cuenta</h1>
            <p class="mt-1 text-sm text-gray-500">Ingresá para enviar tu pedido y seguir tus compras.</p>
        </div>

        <form wire:submit="login" class="mt-8 space-y-5">
            <div>
                <label for="codigo" class="block text-sm font-semibold text-tinta">Email <span class="font-normal text-gray-400">(o nº de cliente mayorista)</span></label>
                <input wire:model="codigo" id="codigo" type="text" autocomplete="username" autofocus
                    placeholder="tu@email.com"
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                @error('codigo') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-tinta">Contraseña</label>
                <input wire:model="password" id="password" type="password" autocomplete="current-password"
                    placeholder="Tu contraseña"
                    class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1.5 text-xs text-gray-400">Cliente mayorista, primer ingreso: tu contraseña es tu CUIT (solo números, sin guiones).</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-600 select-none">
                <input wire:model="recordar" type="checkbox" class="rounded border-gray-300 text-marca-600 focus:ring-marca-400">
                Mantener sesión iniciada
            </label>

            <button type="submit"
                class="w-full rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold py-3 shadow-md shadow-lima-500/30 transition disabled:opacity-60"
                wire:loading.attr="disabled" wire:target="login">
                <span wire:loading.remove wire:target="login">Ingresar</span>
                <span wire:loading wire:target="login">Ingresando…</span>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            ¿No tenés cuenta?
            <a href="{{ route('registro') }}" wire:navigate class="font-semibold text-marca-600 hover:underline">Creá tu cuenta</a>
        </p>
        <p class="mt-2 text-center text-sm text-gray-500">
            <a href="{{ route('recuperar') }}" wire:navigate class="font-semibold text-marca-600 hover:underline">Olvidé mi contraseña</a>
        </p>
        <p class="mt-2 text-center text-xs text-gray-400">
            ¿No tenés email cargado o acceso? Escribinos al
            <a href="https://wa.me/5492235473289" target="_blank" class="font-semibold text-marca-500 hover:underline">WhatsApp</a>.
        </p>
    </div>

    <p class="mt-6 text-center text-xs text-gray-400">
        <a href="{{ route('home') }}" wire:navigate class="hover:text-marca-600 transition">← Volver al inicio</a>
    </p>
</div>

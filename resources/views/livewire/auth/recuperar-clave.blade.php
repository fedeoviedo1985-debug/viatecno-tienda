<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-xl shadow-marca-900/5 ring-1 ring-gray-100 p-8">
        <div class="text-center">
            <img src="/img/logo.png" alt="Via Tecno" class="h-12 w-auto mx-auto">
            <h1 class="mt-6 font-display text-2xl font-bold text-tinta">Recuperar contraseña</h1>
            <p class="mt-1 text-sm text-gray-500">Te enviamos un enlace a tu email para crear una nueva.</p>
        </div>

        @if ($emailMasked)
            <div class="mt-8 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-5 text-center">
                <p class="text-3xl">📧</p>
                <p class="mt-2 font-bold text-tinta">¡Listo!</p>
                <p class="mt-1 text-sm text-gray-600">Te enviamos un enlace a <strong>{{ $emailMasked }}</strong>. Revisá tu correo (y la carpeta de spam). El enlace vence en 60 minutos.</p>
            </div>
        @else
            <form wire:submit="enviar" class="mt-8 space-y-5">
                <div>
                    <label for="codigo" class="block text-sm font-semibold text-tinta">Email <span class="font-normal text-gray-400">(o nº de cliente mayorista)</span></label>
                    <input wire:model="codigo" id="codigo" type="text" autofocus placeholder="tu@email.com"
                        class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 focus:ring-2 focus:ring-marca-200 px-4 py-2.5 text-sm outline-none transition">
                    @error('codigo') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" wire:target="enviar"
                    class="w-full rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold py-3 shadow-md shadow-lima-500/30 transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="enviar">Enviarme el enlace</span>
                    <span wire:loading wire:target="enviar">Enviando…</span>
                </button>
            </form>
            <p class="mt-6 text-center text-sm text-gray-500">
                ¿No tenés email cargado? Escribinos al
                <a href="https://wa.me/5492235473289" target="_blank" class="font-semibold text-marca-600 hover:underline">WhatsApp</a>
                y te la reseteamos.
            </p>
        @endif
    </div>

    <p class="mt-6 text-center text-xs text-gray-400">
        <a href="{{ route('login') }}" wire:navigate class="hover:text-marca-600 transition">← Volver al ingreso</a>
    </p>
</div>

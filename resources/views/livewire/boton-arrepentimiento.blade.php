<div class="mx-auto max-w-2xl px-4 py-10">
    <h1 class="font-display text-2xl font-bold text-tinta">Botón de arrepentimiento</h1>
    <p class="mt-2 text-sm text-gray-600 leading-relaxed">
        Si compraste en los últimos <strong>10 días corridos</strong>, tenés derecho a arrepentirte de la compra y
        pedir la devolución sin costo (Ley 24.240 y Res. 424/2020). Completá el formulario y te contactamos para
        coordinar la devolución y el reintegro.
    </p>

    @if ($constancia)
        <div class="mt-6 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-6 text-center">
            <p class="text-4xl">✅</p>
            <p class="mt-2 font-bold text-tinta text-lg">Solicitud registrada</p>
            <p class="mt-1 text-sm text-gray-600">Tu número de constancia es:</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-lima-700">{{ $constancia }}</p>
            <p class="mt-3 text-xs text-gray-500">Guardalo. Te contactamos por email dentro de las 24 hs hábiles para coordinar la devolución.</p>
        </div>
    @else
        <form wire:submit="enviar" class="mt-6 space-y-4 rounded-2xl bg-white ring-1 ring-gray-100 p-6">
            <div>
                <label class="block text-sm font-semibold text-tinta">Nombre y apellido</label>
                <input wire:model="nombre" type="text" class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 px-4 py-2.5 text-sm outline-none transition">
                @error('nombre') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-tinta">Email</label>
                    <input wire:model="email" type="email" class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 px-4 py-2.5 text-sm outline-none transition">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-tinta">Teléfono <span class="font-normal text-gray-400">(opcional)</span></label>
                    <input wire:model="telefono" type="text" class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 px-4 py-2.5 text-sm outline-none transition">
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold text-tinta">Número de pedido <span class="font-normal text-gray-400">(si lo tenés, ej. P-000123)</span></label>
                <input wire:model="pedido_numero" type="text" class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 px-4 py-2.5 text-sm outline-none transition">
            </div>
            <div>
                <label class="block text-sm font-semibold text-tinta">¿Qué compraste y qué querés devolver?</label>
                <textarea wire:model="detalle" rows="4" class="mt-1.5 w-full rounded-xl border-2 border-gray-200 focus:border-marca-500 px-4 py-2.5 text-sm outline-none transition"
                          placeholder="Contanos el producto, la fecha de compra y el motivo (no es obligatorio dar motivo)."></textarea>
                @error('detalle') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled"
                class="w-full rounded-xl bg-marca-600 hover:bg-marca-700 text-white font-bold py-3 text-sm transition disabled:opacity-60">
                <span wire:loading.remove>Enviar solicitud de arrepentimiento</span>
                <span wire:loading>Registrando…</span>
            </button>
            <p class="text-center text-[11px] text-gray-400">Vas a recibir un número de constancia al enviar.</p>
        </form>
    @endif
</div>

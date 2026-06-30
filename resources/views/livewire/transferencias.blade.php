<div class="mx-auto max-w-4xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Datos para transferencias</h1>
            <p class="text-sm text-gray-500">Tocá <strong>Copiar</strong> para pegar el CBU/CVU o el alias en tu app del banco.</p>
        </div>
        @if ($esDev)
            <button wire:click="nuevo" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-sm transition">+ Cuenta</button>
        @endif
    </div>

    <div class="mt-5 grid sm:grid-cols-2 gap-4">
        @forelse ($cuentas as $c)
            <div wire:key="cta-{{ $c->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-4 {{ $c->activo ? '' : 'opacity-50' }}">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-tinta text-lg">{{ $c->banco }}</h2>
                    @if ($esDev)
                        <div class="flex items-center gap-1">
                            @unless ($c->activo)<span class="text-[10px] uppercase text-gray-400">oculta</span>@endunless
                            <button wire:click="editar({{ $c->id }})" class="text-xs text-marca-600 hover:underline">Editar</button>
                            <button wire:click="eliminar({{ $c->id }})" wire:confirm="¿Eliminar esta cuenta?" class="text-xs text-red-500 hover:underline">Borrar</button>
                        </div>
                    @endif
                </div>
                <p class="text-xs text-gray-500 mt-0.5">{{ $c->titular }} · CUIT {{ $c->cuit }}</p>
                <p class="text-xs text-gray-400">{{ $c->tipo_cuenta }}@if ($c->numero) · N° {{ $c->numero }}@endif @if ($c->nota) · {{ $c->nota }}@endif</p>

                <div class="mt-3 space-y-2">
                    <div class="flex items-center justify-between gap-2 rounded-xl bg-gray-50 px-3 py-2">
                        <div class="min-w-0">
                            <p class="text-[10px] uppercase tracking-wide text-gray-400">{{ $c->clave_tipo }}</p>
                            <p class="font-mono text-sm text-tinta truncate">{{ $c->clave }}</p>
                        </div>
                        <button x-data="{ ok: false }" @click="navigator.clipboard.writeText('{{ $c->clave }}'); ok=true; setTimeout(()=>ok=false,1500)"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-bold transition"
                            :class="ok ? 'bg-lima-500 text-white' : 'bg-marca-600 text-white hover:bg-marca-700'">
                            <span x-text="ok ? '¡Copiado!' : 'Copiar'"></span>
                        </button>
                    </div>
                    @if ($c->alias)
                        <div class="flex items-center justify-between gap-2 rounded-xl bg-gray-50 px-3 py-2">
                            <div class="min-w-0">
                                <p class="text-[10px] uppercase tracking-wide text-gray-400">Alias</p>
                                <p class="font-mono text-sm text-tinta truncate">{{ $c->alias }}</p>
                            </div>
                            <button x-data="{ ok: false }" @click="navigator.clipboard.writeText('{{ $c->alias }}'); ok=true; setTimeout(()=>ok=false,1500)"
                                class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-bold transition"
                                :class="ok ? 'bg-lima-500 text-white' : 'bg-marca-600 text-white hover:bg-marca-700'">
                                <span x-text="ok ? '¡Copiado!' : 'Copiar'"></span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-gray-400">No hay cuentas cargadas.</p>
        @endforelse
    </div>

    <p class="mt-4 text-xs text-gray-400">Una vez hecha la transferencia, enviá el comprobante a tu vendedor.</p>

    {{-- Modal de edición (Dev) --}}
    @if ($editando)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta">{{ $editId ? 'Editar cuenta' : 'Nueva cuenta' }}</h3>
                    <button wire:click="cerrar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 grid grid-cols-2 gap-3 text-sm">
                    @foreach (['banco' => 'Banco', 'titular' => 'Titular', 'cuit' => 'CUIT', 'tipo_cuenta' => 'Tipo de cuenta', 'numero' => 'N° de cuenta', 'alias' => 'Alias', 'nota' => 'Nota'] as $campo => $label)
                        <div class="{{ in_array($campo, ['banco','alias']) ? '' : 'col-span-2' }}">
                            <label class="block text-xs font-semibold text-tinta mb-1">{{ $label }}</label>
                            <input type="text" wire:model="f.{{ $campo }}" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                            @error('f.'.$campo) <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <div>
                        <label class="block text-xs font-semibold text-tinta mb-1">Tipo de clave</label>
                        <select wire:model="f.clave_tipo" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                            <option value="CBU">CBU</option>
                            <option value="CVU">CVU</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-tinta mb-1">Orden</label>
                        <input type="number" wire:model="f.orden" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-tinta mb-1">CBU / CVU</label>
                        <input type="text" wire:model="f.clave" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 font-mono outline-none focus:border-marca-400">
                        @error('f.clave') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="col-span-2 inline-flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="f.activo" class="rounded"> Visible para clientes y vendedores
                    </label>
                </div>
                <div class="p-4 border-t border-gray-100 flex justify-end gap-2">
                    <button wire:click="cerrar" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                    <button wire:click="guardar" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-5 py-2 text-sm transition">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1500)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Guardado ✓
    </div>
</div>

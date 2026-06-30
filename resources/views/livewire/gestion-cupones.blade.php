<div class="mx-auto max-w-5xl px-4 py-8">
    @php $fmt = fn ($n) => '$' . number_format((float) $n, 0, ',', '.'); @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Cupones</h1>
            <p class="text-sm text-gray-500">Descuentos y envío gratis para los clientes.</p>
        </div>
        <button wire:click="nuevo" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-sm transition">+ Cupón</button>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-3 py-2">Código</th>
                    <th class="text-left font-semibold px-3 py-2">Beneficio</th>
                    <th class="text-right font-semibold px-3 py-2">Mín.</th>
                    <th class="text-left font-semibold px-3 py-2">Vigencia</th>
                    <th class="text-center font-semibold px-3 py-2">Usos</th>
                    <th class="text-center font-semibold px-3 py-2">Activo</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($cupones as $c)
                    <tr wire:key="cup-{{ $c->id }}" class="hover:bg-gray-50/50 {{ $c->activo ? '' : 'opacity-50' }}">
                        <td class="px-3 py-2 font-mono font-bold text-tinta">{{ $c->codigo }}</td>
                        <td class="px-3 py-2 text-gray-600">
                            @php
                                $benef = [];
                                if ($c->porcentaje > 0) $benef[] = rtrim(rtrim(number_format($c->porcentaje, 2, ',', '.'), '0'), ',') . '% off';
                                if ($c->envio_gratis) $benef[] = 'envío gratis';
                            @endphp
                            {{ implode(' + ', $benef) ?: '—' }}
                        </td>
                        <td class="px-3 py-2 text-right text-gray-500">{{ $c->monto_minimo > 0 ? $fmt($c->monto_minimo) : '—' }}</td>
                        <td class="px-3 py-2 text-xs text-gray-500">
                            {{ $c->desde?->format('d/m/y') ?? '…' }} → {{ $c->hasta?->format('d/m/y') ?? '…' }}
                        </td>
                        <td class="px-3 py-2 text-center text-xs text-gray-500">{{ $c->usos }}{{ $c->usos_max ? '/'.$c->usos_max : '' }}</td>
                        <td class="px-3 py-2 text-center">
                            <button wire:click="toggleActivo({{ $c->id }})"
                                class="inline-flex h-6 w-11 items-center rounded-full transition {{ $c->activo ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                                <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                            </button>
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <button wire:click="editar({{ $c->id }})" class="text-xs text-marca-600 hover:underline">Editar</button>
                            <button wire:click="eliminar({{ $c->id }})" wire:confirm="¿Eliminar el cupón?" class="ml-2 text-xs text-red-500 hover:underline">Borrar</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-10 text-center text-gray-400">No hay cupones. Creá el primero.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($editando)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta">{{ $editId ? 'Editar cupón' : 'Nuevo cupón' }}</h3>
                    <button wire:click="cerrar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 grid grid-cols-2 gap-3 text-sm">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-tinta mb-1">Código</label>
                        <input type="text" wire:model="f.codigo" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 uppercase font-mono outline-none focus:border-marca-400">
                        @error('f.codigo') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-tinta mb-1">Descripción</label>
                        <input type="text" wire:model="f.descripcion" placeholder="ej. Promo verano" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-tinta mb-1">% de descuento</label>
                        <input type="number" min="0" max="100" step="0.5" wire:model="f.porcentaje" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                        @error('f.porcentaje') <p class="text-[11px] text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-tinta mb-1">Monto mínimo ($)</label>
                        <input type="number" min="0" step="1000" wire:model="f.monto_minimo" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-tinta mb-1">Desde</label>
                        <input type="date" wire:model="f.desde" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-tinta mb-1">Hasta</label>
                        <input type="date" wire:model="f.hasta" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-tinta mb-1">Usos máx. (opcional)</label>
                        <input type="number" min="1" wire:model="f.usos_max" placeholder="ilimitado" class="w-full rounded-lg border-2 border-gray-200 px-2.5 py-1.5 outline-none focus:border-marca-400">
                    </div>
                    <label class="inline-flex items-center gap-2 mt-5">
                        <input type="checkbox" wire:model="f.envio_gratis" class="rounded"> Envío gratis
                    </label>
                    <label class="col-span-2 inline-flex items-center gap-2">
                        <input type="checkbox" wire:model="f.activo" class="rounded"> Activo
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

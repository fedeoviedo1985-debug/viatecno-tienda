<div class="mx-auto max-w-5xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Personal</h1>
            <p class="text-sm text-gray-500">Equipo interno y sus permisos.</p>
        </div>
        <button wire:click="nuevo" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-sm transition">+ Nuevo</button>
    </div>

    @error('general') <p class="mt-3 rounded-xl bg-red-50 text-red-700 text-sm px-3 py-2">{{ $message }}</p> @enderror

    <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-3 py-2">Nombre</th>
                    <th class="text-left font-semibold px-3 py-2">Email</th>
                    <th class="text-left font-semibold px-3 py-2">Rol</th>
                    <th class="text-center font-semibold px-3 py-2">Cód. vend.</th>
                    <th class="text-center font-semibold px-3 py-2">Productos</th>
                    <th class="text-center font-semibold px-3 py-2">Pedidos</th>
                    <th class="text-center font-semibold px-3 py-2">Devol.</th>
                    <th class="text-center font-semibold px-3 py-2">Activo</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($personal as $u)
                    <tr wire:key="staff-{{ $u->id }}" class="hover:bg-gray-50/50 {{ $u->activo ? '' : 'bg-gray-50 text-gray-400' }}">
                        <td class="px-3 py-2 font-semibold text-tinta">
                            {{ $u->name }}
                            @if ($u->id === $miId)<span class="ml-1 text-[10px] font-bold uppercase text-marca-500">vos</span>@endif
                        </td>
                        <td class="px-3 py-2 text-gray-500">{{ $u->email }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold
                                {{ $u->rol === 'dev' ? 'bg-marca-100 text-marca-700' : ($u->rol === 'ceo' ? 'bg-lima-100 text-lima-800' : 'bg-gray-100 text-gray-600') }}">
                                {{ $roles[$u->rol] ?? $u->rol }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-center font-mono text-xs text-gray-500">{{ $u->cod_vended ?: '—' }}</td>
                        <td class="px-3 py-2 text-center">
                            @if ($u->esDev())
                                <span class="text-[11px] text-gray-400" title="El Dev siempre puede">siempre</span>
                            @else
                                <button wire:click="togglePuedeProductos({{ $u->id }})" title="Permitir gestionar e importar productos"
                                    class="inline-flex h-6 w-11 items-center rounded-full transition {{ $u->puede_productos ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                                    <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                                </button>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            @if ($u->esDev())
                                <span class="text-[11px] text-gray-400" title="El Dev siempre puede">siempre</span>
                            @else
                                <button wire:click="togglePuedePedidos({{ $u->id }})" title="Permitir gestionar pedidos (avanzar, editar, envío)"
                                    class="inline-flex h-6 w-11 items-center rounded-full transition {{ $u->puede_pedidos ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                                    <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                                </button>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            @if ($u->esDev())
                                <span class="text-[11px] text-gray-400" title="El Dev siempre puede">siempre</span>
                            @else
                                <button wire:click="togglePuedeDevoluciones({{ $u->id }})" title="Permitir gestionar devoluciones"
                                    class="inline-flex h-6 w-11 items-center rounded-full transition {{ $u->puede_devoluciones ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                                    <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                                </button>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            @if ($u->id === $miId)
                                <span class="text-[11px] text-gray-400">—</span>
                            @else
                                <button wire:click="toggleActivo({{ $u->id }})"
                                    class="inline-flex h-6 w-11 items-center rounded-full transition {{ $u->activo ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                                    <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                                </button>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">
                            <button wire:click="editar({{ $u->id }})" class="rounded-lg border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-1.5 text-xs transition">Editar</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Modal alta/edición --}}
    @if ($mostrandoModal)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta">{{ $editandoId ? 'Editar miembro' : 'Nuevo miembro' }}</h3>
                    <button wire:click="cerrar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Nombre</label>
                        <input type="text" wire:model="eName" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('eName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Email (usuario de acceso)</label>
                        <input type="email" wire:model="eEmail" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('eEmail') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Rol</label>
                        <select wire:model.live="eRol" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                            @foreach ($roles as $clave => $label)
                                <option value="{{ $clave }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('eRol') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    @if ($eRol === 'vendedor')
                        <div>
                            <label class="block text-sm font-semibold text-tinta mb-1">Código de vendedor (Tango)</label>
                            <input type="text" wire:model="eCodVended" placeholder="ej. 02, 10, 13"
                                class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                            <p class="mt-1 text-[11px] text-gray-400">Define qué clientes y pedidos ve (los de ese código).</p>
                            @error('eCodVended') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">{{ $editandoId ? 'Nueva clave (opcional)' : 'Clave' }}</label>
                        <input type="text" wire:model="ePassword" autocomplete="new-password"
                            placeholder="{{ $editandoId ? 'Dejar vacío para no cambiar' : 'Mínimo 6 caracteres' }}"
                            class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('ePassword') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="p-4 border-t border-gray-100 flex justify-end gap-2">
                    <button wire:click="cerrar" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                    <button wire:click="guardar" wire:loading.attr="disabled" class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-5 py-2 text-sm transition">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Toast --}}
    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1800)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Guardado ✓
    </div>
</div>

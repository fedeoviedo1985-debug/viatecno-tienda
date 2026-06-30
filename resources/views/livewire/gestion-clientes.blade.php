<div class="mx-auto max-w-6xl px-4 py-8"
     x-data="{ toast: '' }"
     x-on:clave-reseteada.window="toast = 'Clave reseteada. El cliente entra con su CUIT y elige una nueva.'; setTimeout(() => toast = '', 4000)">
    <div x-show="toast" x-cloak x-transition
         class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold"
         x-text="toast"></div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Clientes</h1>
            <p class="text-sm text-gray-500">
                Acceso web a la tienda.
                <span class="font-semibold text-lima-700">{{ number_format($totalActivos, 0, ',', '.') }} habilitados</span>
                @if ($totalInactivos > 0)
                    · <span class="font-semibold text-red-600">{{ number_format($totalInactivos, 0, ',', '.') }} bloqueados</span>
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <input type="search" wire:model.live.debounce.400ms="busqueda" placeholder="Buscar nombre, código, CUIT…"
                class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400 w-64">
            <select wire:model.live="filtro" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                <option value="">Todos</option>
                <option value="habilitados">Habilitados</option>
                <option value="deshabilitados">Bloqueados</option>
                <option value="sin_vendedor">Sin vendedor activo</option>
            </select>
        </div>
    </div>

    @if ($puedeEditar)
        <p class="mt-3 rounded-xl bg-marca-50 text-marca-800 text-xs px-3 py-2 ring-1 ring-marca-100">
            Por defecto, todo cliente cargado en Tango puede ingresar. Apagá el interruptor para
            <strong>bloquear el acceso</strong> de un cliente puntual sin darlo de baja en Tango.
        </p>

        {{-- Reasignar cartera: mover todos los clientes de un vendedor a otro (ej. cuando alguien se va). --}}
        @if ($codsEnUso->isNotEmpty())
            <div class="mt-3 rounded-xl bg-white ring-1 ring-gray-100 p-3" x-data="{ open: false }">
                <button type="button" @click="open=!open" class="text-sm font-semibold text-marca-700 hover:underline">↪ Reasignar cartera de un vendedor</button>
                <div x-show="open" x-cloak class="mt-3 flex flex-wrap items-end gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">De (origen)</label>
                        <select wire:model="reOrigen" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm">
                            <option value="">—</option>
                            @foreach ($codsEnUso as $cod => $cant)
                                <option value="{{ $cod }}">{{ $cod }} · {{ $cant }} cliente(s){{ in_array($cod, $codsActivos) ? '' : ' · ⚠ sin vendedor activo' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 mb-1">A (vendedor activo)</label>
                        <select wire:model="reDestino" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm">
                            <option value="">—</option>
                            @foreach ($vendedoresActivos as $v)
                                <option value="{{ $v->cod_vended }}">{{ $v->name }} ({{ $v->cod_vended }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button wire:click="reasignarCartera" wire:confirm="¿Reasignar TODOS los clientes del vendedor origen al destino?"
                        class="rounded-xl bg-marca-600 hover:bg-marca-700 text-white font-bold px-4 py-2 text-sm transition">Reasignar</button>
                    @error('reDestino') <p class="text-xs text-red-600 w-full">{{ $message }}</p> @enderror
                </div>
                @if (session('reasignados'))<p class="mt-2 text-xs text-lima-700 font-semibold">{{ session('reasignados') }}</p>@endif
            </div>
        @endif
    @endif

    <div wire:loading.delay class="mt-2 text-xs text-marca-600">Actualizando…</div>

    <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-3 py-2">Código</th>
                    <th class="text-left font-semibold px-3 py-2">Razón social</th>
                    <th class="text-left font-semibold px-3 py-2">Localidad</th>
                    <th class="text-left font-semibold px-3 py-2">Último ingreso</th>
                    <th class="text-center font-semibold px-3 py-2">Acceso web</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($clientes as $c)
                    <tr wire:key="cli-{{ $c->id }}" class="hover:bg-gray-50/50 {{ $c->autorizado_web ? '' : 'bg-red-50/40' }}">
                        <td class="px-3 py-2 font-mono text-xs text-gray-500">{{ $c->cod_client }}</td>
                        <td class="px-3 py-2 font-semibold text-tinta">{{ $c->razon_social }}</td>
                        <td class="px-3 py-2 text-gray-500">{{ $c->localidad ?: '—' }}</td>
                        <td class="px-3 py-2 text-gray-500 text-xs">
                            @if ($c->ultimo_ingreso_at)
                                {{ $c->ultimo_ingreso_at->format('d/m/Y H:i') }}
                            @else
                                <span class="text-gray-300">Nunca ingresó</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            <div class="inline-flex items-center gap-2">
                                @if ($puedeEditar)
                                    <button wire:click="toggleAcceso({{ $c->id }})"
                                        title="{{ $c->autorizado_web ? 'Habilitado — clic para bloquear' : 'Bloqueado — clic para habilitar' }}"
                                        class="inline-flex h-6 w-11 items-center rounded-full transition {{ $c->autorizado_web ? 'bg-lima-500 justify-end' : 'bg-gray-300 justify-start' }} px-0.5">
                                        <span class="h-5 w-5 rounded-full bg-white shadow"></span>
                                    </button>
                                    @unless ($c->autorizado_web)
                                        <span class="text-[10px] font-bold uppercase tracking-wide text-red-600">Bloqueado</span>
                                    @endunless
                                @else
                                    {{-- Solo lectura (CEO / vendedor) --}}
                                    @if ($c->autorizado_web)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-lima-700"><span class="h-2 w-2 rounded-full bg-lima-500"></span> Habilitado</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-red-600"><span class="h-2 w-2 rounded-full bg-red-500"></span> Bloqueado</span>
                                    @endif
                                @endif

                                {{-- Reset de clave: la vuelve al CUIT y fuerza el cambio. El vendedor
                                     puede resetear a SUS clientes (la acción re-verifica el alcance). --}}
                                <button wire:click="resetearClave({{ $c->id }})"
                                    wire:confirm="¿Resetear la clave de {{ $c->razon_social }}? Va a poder entrar con su CUIT y se le va a pedir una contraseña nueva."
                                    title="Resetear contraseña (vuelve al CUIT)"
                                    class="ml-1 rounded-lg border border-marca-200 text-marca-700 hover:bg-marca-50 px-2 py-1 text-[11px] font-bold transition">
                                    🔑 Resetear clave
                                </button>

                                @if ($puedeEditar)
                                    {{-- Cuenta corriente: apagada por defecto; Dev la habilita con tope de días (30/60/90). --}}
                                    <select wire:change="setCuentaCorriente({{ $c->id }}, $event.target.value)"
                                        title="Cuenta corriente (pago a plazo)"
                                        class="ml-1 rounded-lg border px-2 py-1 text-[11px] font-bold transition cursor-pointer {{ $c->cc_habilitada ? 'border-marca-300 text-marca-700 bg-marca-50' : 'border-gray-200 text-gray-500' }}">
                                        <option value="0" @selected(! $c->cc_habilitada)>CtaCte: off</option>
                                        <option value="30" @selected($c->cc_dias_max === 30)>CtaCte: 30 días</option>
                                        <option value="60" @selected($c->cc_dias_max === 60)>CtaCte: 60 días</option>
                                        <option value="90" @selected($c->cc_dias_max === 90)>CtaCte: 90 días</option>
                                    </select>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-10 text-center text-gray-400">No hay clientes que coincidan con la búsqueda.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $clientes->links() }}</div>

    {{-- Toast --}}
    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1800)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Guardado ✓
    </div>
</div>

<div class="mx-auto max-w-6xl px-4 py-8">
    @php $fmt = fn ($n) => ((float) $n < 0 ? '-$' : '$') . number_format(abs((float) $n), 0, ',', '.'); @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Comisiones</h1>
            <p class="text-sm text-gray-500">
                Base = (Marcas − IVA) + Tecnocel · Comisión {{ (int) round($tasa * 100) }}% + sueldo básico ·
                {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}
            </p>
            <p class="text-xs text-gray-400 mt-0.5">
                Si las devoluciones superan las ventas del mes, la comisión negativa NO se paga ni toca el sueldo:
                se arrastra como saldo y se descuenta de los meses siguientes.
            </p>
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-wide text-gray-400 mb-1">Período</label>
            <input type="month" wire:model.live="periodo"
                class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
        </div>
    </div>

    <div wire:loading.delay class="mt-2 text-xs text-marca-600">Calculando…</div>

    <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-3 py-2">Vendedor</th>
                    <th class="text-right font-semibold px-3 py-2">Marcas (neto)</th>
                    <th class="text-right font-semibold px-3 py-2">Tecnocel</th>
                    <th class="text-right font-semibold px-3 py-2">Base</th>
                    <th class="text-right font-semibold px-3 py-2">Comisión {{ (int) round($tasa * 100) }}%</th>
                    <th class="text-right font-semibold px-3 py-2">Saldo arrastrado</th>
                    <th class="text-right font-semibold px-3 py-2">A pagar</th>
                    <th class="text-right font-semibold px-3 py-2">Sueldo básico</th>
                    <th class="text-right font-semibold px-3 py-2">Total a liquidar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($filas as $f)
                    <tr wire:key="com-{{ $f->user->id }}" class="hover:bg-gray-50/50 {{ $f->user->activo ? '' : 'opacity-60' }}">
                        <td class="px-3 py-2 font-semibold text-tinta">
                            {{ $f->user->name }}
                            <span class="text-[11px] font-mono text-gray-400">{{ $f->user->cod_vended }}</span>
                            @unless ($f->user->activo)<span class="text-[10px] uppercase text-gray-400">inactivo</span>@endunless
                        </td>
                        <td class="px-3 py-2 text-right text-gray-600">{{ $fmt($f->marcas) }}</td>
                        <td class="px-3 py-2 text-right text-gray-600">{{ $fmt($f->tecnocel) }}</td>
                        <td class="px-3 py-2 text-right font-semibold {{ $f->base < 0 ? 'text-red-600' : 'text-tinta' }}">{{ $fmt($f->base) }}</td>
                        <td class="px-3 py-2 text-right font-semibold {{ $f->comision < 0 ? 'text-red-600' : 'text-marca-700' }}">{{ $fmt($f->comision) }}</td>
                        <td class="px-3 py-2 text-right text-amber-600">
                            {{ $f->arrastre_previo < 0 ? $fmt($f->arrastre_previo) : '—' }}
                        </td>
                        <td class="px-3 py-2 text-right font-semibold text-marca-700">
                            {{ $fmt($f->a_pagar) }}
                            @if ($f->arrastre_nuevo < 0)
                                <div class="text-[10px] font-normal text-amber-600">arrastra {{ $fmt($f->arrastre_nuevo) }} →</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right">
                            <div class="inline-flex items-center gap-1">
                                <span class="text-gray-400 text-xs">$</span>
                                <input type="number" min="0" step="1000"
                                    wire:model="sueldos.{{ $f->user->id }}"
                                    wire:change="guardarSueldo({{ $f->user->id }})"
                                    class="w-28 rounded-lg border-2 border-gray-200 px-2 py-1 text-sm text-right outline-none focus:border-marca-400">
                            </div>
                        </td>
                        <td class="px-3 py-2 text-right font-bold text-lima-700">{{ $fmt($f->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 font-bold text-tinta">
                <tr>
                    <td class="px-3 py-2" colspan="4">Totales</td>
                    <td class="px-3 py-2 text-right text-marca-700">{{ $fmt($totales['comision']) }}</td>
                    <td class="px-3 py-2 text-right text-gray-400">—</td>
                    <td class="px-3 py-2 text-right text-marca-700">{{ $fmt($totales['a_pagar']) }}</td>
                    <td class="px-3 py-2 text-right">{{ $fmt($totales['sueldo']) }}</td>
                    <td class="px-3 py-2 text-right text-lima-700">{{ $fmt($totales['total']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <p class="mt-3 text-[11px] text-gray-400">
        El sueldo básico se guarda al salir del campo. La comisión se calcula automáticamente sobre las ventas.
        "A pagar" es la comisión efectiva del mes (nunca negativa); el saldo negativo se arrastra al mes siguiente.
    </p>

    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1500)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Guardado ✓
    </div>
</div>

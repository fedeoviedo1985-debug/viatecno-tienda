<div class="mx-auto max-w-5xl px-4 py-8">
    @php
        $simb = $moneda === 'USD' ? 'US$ ' : '$';
        $fmt = fn ($n) => $simb . number_format((float) $n, 2, ',', '.');
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Cuenta corriente
                @if ($moneda === 'USD')<span class="ml-1 align-middle rounded bg-marca-50 px-2 py-0.5 text-xs font-bold text-marca-600">EN DÓLARES (US$)</span>@endif
            </h1>
            <p class="text-sm text-gray-500">{{ \Illuminate\Support\Str::title($razon) }} · N° {{ $cod }}</p>
        </div>
        @if ($empresas->count() > 1)
            <div class="flex gap-1">
                @foreach (['marcas' => 'Marcas', 'tecnocel' => 'Tecnocel'] as $k => $v)
                    @if ($empresas->contains($k))
                        <button wire:click="$set('empresa', '{{ $k }}')" class="rounded-lg px-3 py-2 text-xs font-bold transition {{ $empresa === $k ? 'bg-marca-600 text-white' : 'border-2 border-gray-200 text-gray-600 hover:border-marca-400' }}">{{ $v }}</button>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    {{-- Saldo --}}
    <div class="mt-4 rounded-2xl p-5 {{ $saldo > 0 ? 'bg-gradient-to-br from-red-500 to-red-600' : 'bg-gradient-to-br from-lima-500 to-lima-600' }} text-white">
        <p class="text-[11px] uppercase tracking-wide opacity-80">Saldo actual</p>
        <p class="mt-1 text-3xl font-bold">{{ $fmt(abs($saldo)) }}</p>
        <p class="text-xs opacity-90">{{ $saldo > 0 ? 'Saldo deudor (pendiente de pago)' : ($saldo < 0 ? 'Saldo a favor' : 'Sin saldo' ) }}</p>
    </div>

    <div class="mt-4 flex items-center justify-between gap-2">
        <p class="text-xs text-gray-400">Movimientos · más recientes primero</p>
        <p class="text-xs text-gray-400">{{ $movs->total() }} en total</p>
    </div>

    {{-- MOBILE: una tarjeta por movimiento (la tabla no entra en el celular y se
         cortaban los importes). Muestra saldo + debe/haber + comprobante con su PDF. --}}
    <div class="mt-2 space-y-2 sm:hidden">
        @forelse ($movs as $m)
            <div class="rounded-xl ring-1 ring-gray-100 bg-white p-3">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-xs text-gray-500 whitespace-nowrap pt-0.5">{{ $m->fecha_emis?->format('d/m/Y') }}</span>
                    <span class="text-right">
                        <span class="block text-[10px] uppercase tracking-wide text-gray-400 leading-none">Saldo</span>
                        <span class="font-bold {{ $m->saldo > 0 ? 'text-red-600' : 'text-tinta' }}">{{ $fmt($m->saldo) }}</span>
                    </span>
                </div>
                <div class="mt-2 flex items-end justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $m->signo < 0 ? 'bg-lima-50 text-lima-700' : 'bg-gray-100 text-gray-500' }}">{{ $m->t_comp }}</span>
                            <span class="font-mono text-xs text-gray-500 break-all">{{ $m->n_comp }}</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-gray-400">{{ $estados[$m->estado] ?? $m->estado }}@if ($m->leyenda) · {{ $m->leyenda }}@endif</p>
                    </div>
                    <div class="text-right shrink-0">
                        @if ($m->debe > 0)<span class="block text-sm font-semibold text-gray-700">{{ $fmt($m->debe) }}</span><span class="block text-[10px] text-gray-400 leading-none">debe</span>@endif
                        @if ($m->haber > 0)<span class="block text-sm font-semibold text-lima-700">{{ $fmt($m->haber) }}</span><span class="block text-[10px] text-gray-400 leading-none">haber</span>@endif
                    </div>
                </div>
                @if ($m->venta_id)
                    <a href="{{ route($rutaComprobante, $m->venta_id) }}" target="_blank"
                       class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-marca-50 text-marca-700 hover:bg-marca-100 px-3 py-1.5 text-xs font-bold transition">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                        Descargar comprobante
                    </a>
                @endif
            </div>
        @empty
            <div class="rounded-xl ring-1 ring-gray-100 bg-white px-3 py-12 text-center text-gray-400">No hay movimientos en esta cuenta.</div>
        @endforelse
    </div>

    {{-- DESKTOP: tabla --}}
    <div class="mt-2 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white hidden sm:block">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-3 py-2">Fecha</th>
                    <th class="text-left font-semibold px-3 py-2">Comprobante</th>
                    <th class="text-left font-semibold px-3 py-2">Estado</th>
                    <th class="text-right font-semibold px-3 py-2">Debe</th>
                    <th class="text-right font-semibold px-3 py-2">Haber</th>
                    <th class="text-right font-semibold px-3 py-2">Saldo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($movs as $m)
                    <tr class="hover:bg-gray-50/50">
                        <td class="px-3 py-2 text-gray-600 whitespace-nowrap">{{ $m->fecha_emis?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $m->signo < 0 ? 'bg-lima-50 text-lima-700' : 'bg-gray-100 text-gray-500' }}">{{ $m->t_comp }}</span>
                            <span class="font-mono text-xs text-gray-500">{{ $m->n_comp }}</span>
                            @if ($m->leyenda)<span class="text-[10px] text-gray-400">· {{ $m->leyenda }}</span>@endif
                            @if ($m->venta_id)
                                <a href="{{ route($rutaComprobante, $m->venta_id) }}" target="_blank"
                                   class="ml-1 inline-flex items-center gap-1 rounded-md bg-marca-50 text-marca-700 hover:bg-marca-100 px-1.5 py-0.5 text-[10px] font-bold align-middle transition" title="Descargar comprobante">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    PDF
                                </a>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-xs text-gray-500">{{ $estados[$m->estado] ?? $m->estado }}</td>
                        <td class="px-3 py-2 text-right text-gray-700">{{ $m->debe > 0 ? $fmt($m->debe) : '' }}</td>
                        <td class="px-3 py-2 text-right text-lima-700">{{ $m->haber > 0 ? $fmt($m->haber) : '' }}</td>
                        <td class="px-3 py-2 text-right font-semibold {{ $m->saldo > 0 ? 'text-red-600' : 'text-tinta' }}">{{ $fmt($m->saldo) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-12 text-center text-gray-400">No hay movimientos en esta cuenta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($movs->hasPages())
        <div class="mt-3">{{ $movs->links() }}</div>
    @endif

    <p class="mt-3 text-[11px] text-gray-400">El saldo deudor (en rojo) es lo pendiente de pago. El botón <strong>PDF</strong> descarga el comprobante de ese movimiento (cuando está disponible). Si ves diferencias, consultá con tu vendedor.</p>
</div>

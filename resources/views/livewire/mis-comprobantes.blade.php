<div class="mx-auto max-w-4xl px-4 py-8">
    @php $fmt = fn ($n) => '$' . number_format((float) $n, 0, ',', '.'); @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Mis comprobantes</h1>
            <p class="text-sm text-gray-500">Buscá una compra anterior y descargá tu factura o remito.</p>
        </div>
        <input type="search" wire:model.live.debounce.400ms="busqueda" placeholder="Buscar por número…"
            class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400 w-full sm:w-56">
    </div>

    <div wire:loading.delay class="mt-2 text-xs text-marca-600">Buscando…</div>

    {{-- MOBILE: tarjetas (en la tabla se cortaba el botón Descargar en el celular). --}}
    <div class="mt-4 space-y-2 sm:hidden">
        @forelse ($comprobantes as $c)
            <div wire:key="mcm-{{ $c->id }}" class="rounded-xl ring-1 ring-gray-100 bg-white p-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $c->t_comp === 'N/C' ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500' }}">{{ $c->t_comp }}</span>
                            <span class="font-mono text-xs text-gray-600 break-all">{{ $c->n_comp }}</span>
                        </div>
                        <p class="text-[10px] uppercase text-gray-400 mt-0.5">{{ $c->empresa === 'marcas' ? 'Factura' : 'Remito' }} · {{ $c->fecha_emis?->format('d/m/Y') }}</p>
                    </div>
                    <span class="font-semibold text-tinta shrink-0">{{ $fmt($c->importe * $c->signo) }}</span>
                </div>
                <a href="{{ route('comprobante.cliente', $c) }}" target="_blank"
                   class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-marca-600 hover:bg-marca-700 text-white font-bold px-3 py-1.5 text-xs transition">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Descargar
                </a>
            </div>
        @empty
            <div class="rounded-xl ring-1 ring-gray-100 bg-white px-3 py-12 text-center text-gray-400">
                @if (trim($busqueda) !== '') No encontramos comprobantes con ese número. @else Todavía no hay compras registradas. @endif
            </div>
        @endforelse
    </div>

    {{-- DESKTOP: tabla --}}
    <div class="mt-4 overflow-x-auto rounded-2xl ring-1 ring-gray-100 bg-white hidden sm:block">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr>
                    <th class="text-left font-semibold px-4 py-2">Fecha</th>
                    <th class="text-left font-semibold px-4 py-2">Comprobante</th>
                    <th class="text-right font-semibold px-4 py-2">Importe</th>
                    <th class="px-4 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($comprobantes as $c)
                    <tr wire:key="mc-{{ $c->id }}" class="hover:bg-gray-50/50">
                        <td class="px-4 py-2 text-gray-600">{{ $c->fecha_emis?->format('d/m/Y') }}</td>
                        <td class="px-4 py-2">
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $c->t_comp === 'N/C' ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500' }}">{{ $c->t_comp }}</span>
                            <span class="font-mono text-xs text-gray-600">{{ $c->n_comp }}</span>
                            <span class="ml-1 text-[10px] uppercase text-gray-300">{{ $c->empresa === 'marcas' ? 'Factura' : 'Remito' }}</span>
                        </td>
                        <td class="px-4 py-2 text-right font-semibold text-tinta">{{ $fmt($c->importe * $c->signo) }}</td>
                        <td class="px-4 py-2 text-right">
                            <a href="{{ route('comprobante.cliente', $c) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-marca-600 hover:bg-marca-700 text-white font-bold px-3 py-1.5 text-xs transition">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                Descargar
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-12 text-center text-gray-400">
                        @if (trim($busqueda) !== '') No encontramos comprobantes con ese número. @else Todavía no hay compras registradas. @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $comprobantes->links() }}</div>
</div>

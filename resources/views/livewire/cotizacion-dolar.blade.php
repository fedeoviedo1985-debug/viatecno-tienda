<div wire:poll.600s="cargar">
    @if ($venta)
        <div class="inline-flex items-center gap-2 rounded-full bg-white/10 ring-1 ring-white/15 pl-1 pr-3 py-0.5 whitespace-nowrap"
            title="Cotización del Banco de la Nación Argentina{{ $compra ? ' · Compra $'.number_format($compra, 0, ',', '.') : '' }} · Venta ${{ number_format($venta, 0, ',', '.') }}{{ $fuente !== 'BNA' ? ' (fuente de respaldo)' : '' }}">
            {{-- Símbolo de divisa (billete) en círculo lima --}}
            <span class="grid place-items-center h-6 w-6 rounded-full bg-lima-400 text-marca-900 shrink-0">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="6" width="20" height="12" rx="2.5"/>
                    <circle cx="12" cy="12" r="2.5"/>
                    <path d="M6 12h.01M18 12h.01"/>
                </svg>
            </span>
            <span class="inline-flex items-baseline gap-1.5 leading-none">
                <span class="text-[11px] sm:text-xs font-medium text-marca-100">Dólar Banco Nación</span>
                <span class="text-sm font-bold text-white tabular-nums">${{ number_format($venta, 0, ',', '.') }}</span>
                @if ($desactualizado)
                    <span class="text-amber-300 text-xs font-bold" title="No pudimos actualizar la cotización; este valor puede estar desactualizado.">⚠</span>
                @endif
            </span>
        </div>
    @else
        <span class="inline-flex items-center gap-1.5 text-marca-200 text-xs whitespace-nowrap">
            <span class="grid place-items-center h-5 w-5 rounded-full bg-white/10 text-[10px] font-bold">$</span>
            Dólar Banco Nación s/d
        </span>
    @endif
</div>

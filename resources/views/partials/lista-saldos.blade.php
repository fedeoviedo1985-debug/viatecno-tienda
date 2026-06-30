{{--
  Lista de saldos de cuenta corriente (deudores o acreedores), en una moneda.
  Params:
    $items      Collection de {cod_client, razon_social, saldo, moneda}
    $titulo     string   · $emoji string
    $tono       'deuda' | 'favor'  (colores + signo)
    $simbolo    '$' | 'US$'  · $decimales int
    $toggleProp string (propiedad Livewire del toggle) · $expandido bool
--}}
@php
    $favor   = $tono === 'favor';
    $ring    = $favor ? 'ring-emerald-200' : 'ring-amber-200';
    $bg      = $favor ? 'bg-emerald-50 hover:bg-emerald-100' : 'bg-amber-50 hover:bg-amber-100';
    $txt     = $favor ? 'text-emerald-600' : 'text-red-600';
    $signo   = $favor ? '+' : '';
    $simb    = $simbolo === 'US$' ? 'US$ ' : '$';
    $total   = $items->sum('saldo');
    $rotulo  = $favor ? 'total a favor' : 'total a cobrar';
    $fmt     = fn ($n) => $signo . $simb . number_format((float) $n, $decimales, ',', '.');
@endphp

@if ($items->isNotEmpty())
    <div class="mt-4 rounded-2xl bg-white ring-1 {{ $ring }} p-4">
        <div class="flex items-baseline justify-between gap-2 flex-wrap">
            <h2 class="font-bold text-tinta text-sm">{{ $emoji }} {{ $titulo }}
                @if ($simbolo === 'US$')<span class="ml-1 rounded bg-marca-50 px-1.5 py-0.5 text-[10px] font-bold text-marca-600">EN DÓLARES</span>@endif
            </h2>
            <span class="text-xs text-gray-500">{{ $items->count() }} {{ $items->count() === 1 ? 'cliente' : 'clientes' }} · {{ $rotulo }} <span class="font-bold {{ $txt }}">{{ $fmt($total) }}</span></span>
        </div>
        <div class="mt-2 grid sm:grid-cols-2 lg:grid-cols-3 gap-2 {{ $expandido ? 'max-h-96 overflow-y-auto pr-1' : '' }}">
            @foreach (($expandido ? $items : $items->take(12)) as $d)
                <a href="{{ route('gestion.cuenta', $d->cod_client) }}" target="_blank" class="flex items-center justify-between gap-2 rounded-xl {{ $bg }} px-3 py-2 transition">
                    <span class="text-sm text-gray-700 truncate">{{ \Illuminate\Support\Str::title($d->razon_social) }}</span>
                    <span class="text-sm font-bold {{ $txt }} shrink-0">{{ $fmt($d->saldo) }}</span>
                </a>
            @endforeach
        </div>
        @if ($items->count() > 12)
            <button type="button" wire:click="$toggle('{{ $toggleProp }}')" class="mt-3 text-xs font-bold text-marca-600 hover:underline">
                {{ $expandido ? '▲ Ver menos' : '▼ Ver todos los ' . $items->count() . ' clientes' }}
            </button>
        @endif
    </div>
@endif

{{-- Link "Pedidos" con badge en vivo (se auto-refresca y avisa al entrar uno nuevo). --}}
<a href="{{ route('gestion.pedidos') }}" wire:poll.25s="chequear"
   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ request()->routeIs('gestion.pedidos') ? 'bg-white/15' : 'text-white/70 hover:text-white' }}">
    Pedidos
    @if ($cuenta > 0)
        <span title="{{ $cuenta }} pedido(s) nuevo(s) sin procesar" class="inline-flex items-center justify-center rounded-full bg-red-500 text-white text-[10px] font-bold leading-none min-w-[18px] h-[18px] px-1">{{ $cuenta }}</span>
    @endif
</a>

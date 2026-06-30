{{-- Link "Devoluciones" con badge en vivo (se auto-refresca y avisa al entrar uno nuevo). --}}
<a href="{{ route('gestion.rmas') }}" wire:poll.30s="chequear"
   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ request()->routeIs('gestion.rmas') ? 'bg-white/15' : 'text-white/70 hover:text-white' }}">
    Devoluciones
    @if ($cuenta > 0)
        <span title="{{ $cuenta }} devolución(es) nueva(s) sin atender" class="inline-flex items-center justify-center rounded-full bg-red-500 text-white text-[10px] font-bold leading-none min-w-[18px] h-[18px] px-1">{{ $cuenta }}</span>
    @endif
</a>

{{-- Links del panel de gestión, según rol. Se usa en el nav horizontal (desktop) y
     en el drawer (mobile). $mobile cambia el tamaño y, en "Pedidos", usa un link plano
     con badge (el componente <livewire:aviso-pedidos> vive una sola vez, en el desktop). --}}
@php
    $staff = auth('staff')->user();
    $m = $mobile ?? false;
    $base = $m
        ? 'block rounded-lg px-3 py-2.5 text-sm font-semibold transition'
        : 'rounded-lg px-3 py-1.5 text-sm font-semibold transition';
    $act = fn ($r) => request()->routeIs($r) ? 'bg-white/15 text-white' : 'text-white/70 hover:text-white';
@endphp

@if ($staff?->veTodo())
    <a href="{{ route('gestion.dashboard') }}" class="{{ $base }} {{ $act('gestion.dashboard') }}">Dashboard</a>
    <a href="{{ route('gestion.informes') }}" class="{{ $base }} {{ $act('gestion.informes') }}">Informes</a>
    <a href="{{ route('gestion.analisis') }}" class="{{ $base }} {{ $act('gestion.analisis') }}">Análisis</a>
@endif

<a href="{{ route('gestion.mis-ventas') }}" class="{{ $base }} {{ $act('gestion.mis-ventas') }}">{{ $staff?->esVendedor() ? 'Mis ventas' : 'Ventas' }}</a>

@if ($m)
    @php($nuevos = $staff ? \App\Models\Pedido::nuevos()->delStaff($staff)->count() : 0)
    <a href="{{ route('gestion.pedidos') }}" class="{{ $base }} {{ $act('gestion.pedidos') }} flex items-center justify-between">
        Pedidos
        @if ($nuevos > 0)<span class="rounded-full bg-red-500 text-white text-[10px] font-bold leading-none min-w-[18px] h-[18px] px-1 grid place-items-center">{{ $nuevos }}</span>@endif
    </a>
@else
    <livewire:aviso-pedidos />
@endif

<a href="{{ route('gestion.clientes') }}" class="{{ $base }} {{ $act('gestion.clientes') }}">Clientes</a>
<a href="{{ route('gestion.transferencias') }}" class="{{ $base }} {{ $act('gestion.transferencias') }}">Transferencias</a>
<a href="{{ route('gestion.sugerencias') }}" class="{{ $base }} {{ $act('gestion.sugerencias') }}">Sugerencias</a>

@if ($m)
    @php($rmasNuevas = $staff ? \App\Models\Rma::solicitadas()->delStaff($staff)->count() : 0)
    <a href="{{ route('gestion.rmas') }}" class="{{ $base }} {{ $act('gestion.rmas') }} flex items-center justify-between">
        Devoluciones
        @if ($rmasNuevas > 0)<span class="rounded-full bg-red-500 text-white text-[10px] font-bold leading-none min-w-[18px] h-[18px] px-1 grid place-items-center">{{ $rmasNuevas }}</span>@endif
    </a>
@else
    <livewire:aviso-rmas />
@endif

@php($arrPendientes = \App\Models\Arrepentimiento::whereNull('atendido_at')->count())
<a href="{{ route('gestion.arrepentimientos') }}" class="{{ $base }} {{ $act('gestion.arrepentimientos') }} flex items-center justify-between">
    Arrepentimientos
    @if ($arrPendientes > 0)<span class="rounded-full bg-amber-500 text-white text-[10px] font-bold leading-none min-w-[18px] h-[18px] px-1 grid place-items-center">{{ $arrPendientes }}</span>@endif
</a>

@if ($staff?->veComisiones())
    <a href="{{ route('gestion.comisiones') }}" class="{{ $base }} {{ $act('gestion.comisiones') }}">Comisiones</a>
    <a href="{{ route('gestion.cupones') }}" class="{{ $base }} {{ $act('gestion.cupones') }}">Cupones</a>
@endif
@if ($staff?->esCeo())
    <a href="{{ route('gestion.ganancias') }}" class="{{ $base }} {{ $act('gestion.ganancias') }}">Mi ganancia</a>
@endif
@if ($staff?->veTodo())
    <a href="{{ route('gestion.carruseles') }}" class="{{ $base }} {{ $act('gestion.carruseles') }}">Carruseles</a>
    <a href="{{ route('gestion.changelog') }}" class="{{ $base }} {{ $act('gestion.changelog') }}">Novedades</a>
@endif
@can('gestionar-productos')
    <a href="{{ route('gestion.productos') }}" class="{{ $base }} {{ $act('gestion.productos') }}">Productos</a>
    @can('ver-precios')
        <a href="{{ route('gestion.precios') }}" class="{{ $base }} {{ $act('gestion.precios') }}">Precios</a>
    @endcan
    <a href="{{ route('gestion.fotos-color') }}" class="{{ $base }} {{ $act('gestion.fotos-color') }}">Fotos</a>
    <a href="{{ route('gestion.fichas') }}" class="{{ $base }} {{ $act('gestion.fichas') }}">Fichas</a>
@endcan
@if ($staff?->esDev())
    <a href="{{ route('gestion.contenido') }}" class="{{ $base }} {{ $act('gestion.contenido') }}">Contenido</a>
    <a href="{{ route('gestion.banners') }}" class="{{ $base }} {{ $act('gestion.banners') }}">Banners</a>
    <a href="{{ route('gestion.personal') }}" class="{{ $base }} {{ $act('gestion.personal') }}">Personal</a>
@endif

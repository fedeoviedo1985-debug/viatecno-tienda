{{-- Contenido del menú de cuenta del CLIENTE (se usa en el dropdown de desktop y en
     el de mobile). Incluye el nombre, el N° de cliente, los accesos y cerrar sesión. --}}
<div class="px-3 py-2 border-b border-gray-100">
    <p class="font-semibold text-tinta text-sm leading-tight truncate">{{ \Illuminate\Support\Str::title(auth()->user()->razon_social) }}</p>
    <p class="text-xs text-gray-400">Cliente N° {{ auth()->user()->cod_client }}</p>
</div>
<a href="{{ route('mis-pedidos') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-tinta hover:bg-gray-50 transition">Mis pedidos</a>
<a href="{{ route('mis-comprobantes') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-tinta hover:bg-gray-50 transition">Mis comprobantes</a>
<a href="{{ route('mi-cuenta') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-tinta hover:bg-gray-50 transition">Mi cuenta corriente</a>
<a href="{{ route('datos-de-pago') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-tinta hover:bg-gray-50 transition">Datos para transferir</a>
<a href="{{ route('devoluciones') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-tinta hover:bg-gray-50 transition">Devoluciones</a>
<a href="{{ route('sugerir') }}" class="block rounded-lg px-3 py-2 text-sm font-semibold text-tinta hover:bg-gray-50 transition">Sugerir un producto</a>
<form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100 mt-1 pt-1">
    @csrf
    <button type="submit" class="w-full text-left rounded-lg px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50 transition">Cerrar sesión</button>
</form>

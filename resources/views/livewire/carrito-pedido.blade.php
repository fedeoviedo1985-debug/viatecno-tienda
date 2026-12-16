<div class="mx-auto max-w-4xl px-4 py-8" @if ($reservasActivas) wire:poll.20s @endif>
    <div class="flex items-center justify-between">
        <h1 class="font-display text-2xl font-bold text-tinta">Mi pedido</h1>
        @if ($lineas->isNotEmpty())
            <button wire:click="vaciar" wire:confirm="¿Vaciar todo el pedido?" class="text-sm text-gray-400 hover:text-red-600 transition">Vaciar</button>
        @endif
    </div>

    @if (session('aviso_recompra'))
        <div class="mt-4 rounded-xl bg-amber-50 ring-1 ring-amber-200 text-amber-800 px-4 py-3 text-sm font-semibold">
            ⚠ {{ session('aviso_recompra') }}
        </div>
    @endif

    @if (session('pedido_stock'))
        <div class="mt-4 rounded-xl bg-red-50 ring-1 ring-red-200 text-red-700 px-4 py-3 text-sm">
            <p class="font-bold">Se agotó stock mientras armabas tu pedido</p>
            <p class="mt-0.5">Estos artículos ya no están disponibles: <strong>{{ implode(', ', session('pedido_stock')) }}</strong>. Quitalos o ajustá las cantidades y volvé a enviar.</p>
        </div>
    @endif

    {{-- Disponibilidad en vivo (Fase 4): avisa si un artículo del carrito se quedó sin stock --}}
    @if (! empty($agotadosCarrito))
        <div class="mt-4 rounded-xl bg-amber-50 ring-1 ring-amber-200 text-amber-800 px-4 py-3 text-sm">
            <p class="font-bold">Cambió la disponibilidad de tu pedido</p>
            <ul class="mt-1 space-y-0.5">
                @foreach ($agotadosCarrito as $a)
                    <li>
                        <strong>{{ $a['nombre'] }}</strong>:
                        @if ($a['disponible'] <= 0) ya no tiene stock disponible.
                        @else quedan solo {{ $a['disponible'] }} (pediste {{ $a['cantidad'] }}).
                        @endif
                    </li>
                @endforeach
            </ul>
            <p class="mt-1 text-xs">Ajustá las cantidades antes de enviar el pedido.</p>
        </div>
    @endif

    @if ($lineas->isEmpty())
        <div class="text-center py-20">
            <p class="text-5xl">🛒</p>
            <p class="mt-4 text-lg font-semibold text-tinta">Tu pedido está vacío</p>
            <a href="{{ route('productos') }}" wire:navigate class="mt-5 inline-block rounded-full bg-lima-500 hover:bg-lima-600 text-white font-bold px-6 py-2.5 text-sm transition">Ver catálogo</a>
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($lineas as $l)
                @php($p = $l['producto'])
                <div wire:key="linea-{{ $l['key'] }}" class="flex items-center gap-3 sm:gap-4 rounded-2xl bg-white ring-1 ring-gray-100 p-3">
                    <div class="h-16 w-16 shrink-0 grid place-items-center rounded-xl bg-gradient-to-br from-gray-50 to-gray-100 text-3xl overflow-hidden">
                        @if ($p->fotoUrl())
                            <img src="{{ $p->fotoUrl() }}" alt="" class="h-full w-full object-contain p-1 bg-white">
                        @else
                            {{ $p->categoriaIcono() }}
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-tinta leading-tight line-clamp-2">{{ $p->nombreCompleto() }}</p>
                        <p class="text-[11px] text-gray-400">Cód. {{ $p->codigo }}</p>
                        @if ($l['variante'] !== '')<p class="text-[11px] font-semibold text-marca-700 mt-0.5">Modelo: {{ $l['variante'] }}</p>@endif
                        <p class="text-sm font-bold text-marca-700 mt-0.5">${{ number_format($p->precioPesos(), 0, ',', '.') }} <span class="font-normal text-gray-400 text-xs">c/u</span></p>
                        {{-- Avisos del carrito guardado: informan sin tocar nada (lo decide el cliente) --}}
                        @if ($l['sin_stock'])
                            <p class="mt-1 inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 bg-amber-50 rounded-full px-2 py-0.5">⚠ Ya no está disponible</p>
                        @endif
                        @if ($l['precio_cambiado'])
                            <p class="mt-1 text-[11px] font-semibold text-amber-700">Cambió el precio de lista <span class="text-gray-400 font-normal line-through">${{ number_format($l['precio_anterior'], 0, ',', '.') }}</span></p>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button wire:click="decrementar('{{ $p->codigo }}', @js($l['variante']))" class="h-8 w-8 grid place-items-center rounded-full border-2 border-gray-200 text-tinta hover:border-marca-400 transition text-lg leading-none">−</button>
                        <span class="w-8 text-center font-bold text-tinta">{{ $l['cantidad'] }}</span>
                        <button wire:click="incrementar('{{ $p->codigo }}', @js($l['variante']))" class="h-8 w-8 grid place-items-center rounded-full border-2 border-gray-200 text-tinta hover:border-marca-400 transition text-lg leading-none">+</button>
                    </div>
                    <div class="w-24 text-right shrink-0 hidden sm:block">
                        <p class="font-extrabold text-tinta">${{ number_format($l['subtotal'], 0, ',', '.') }}</p>
                    </div>
                    <button wire:click="quitar('{{ $p->codigo }}', @js($l['variante']))" class="shrink-0 text-gray-300 hover:text-red-600 transition" aria-label="Quitar">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                    </button>
                </div>
            @endforeach
        </div>

        {{-- Cupón --}}
        <div class="mt-6 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            @if ($resumen['cupon'])
                <div class="flex items-center justify-between gap-2">
                    <div class="text-sm">
                        <span class="font-bold text-lima-700">🎟️ {{ $resumen['cupon']->codigo }}</span> aplicado
                        <span class="text-gray-500">
                            @if ($resumen['descuento'] > 0)· {{ rtrim(rtrim(number_format($resumen['cupon']->porcentaje, 2, ',', '.'), '0'), ',') }}% off @endif
                            @if ($resumen['envio_gratis'])· envío gratis @endif
                        </span>
                    </div>
                    <button wire:click="quitarCupon" class="text-xs text-gray-400 hover:text-red-600">Quitar</button>
                </div>
            @else
                <label class="block text-sm font-semibold text-tinta mb-1.5">¿Tenés un cupón?</label>
                <div class="flex gap-2">
                    <input type="text" wire:model="cuponInput" wire:keydown.enter="aplicarCupon" placeholder="Código del cupón"
                        class="flex-1 rounded-xl border-2 border-gray-200 px-3 py-2 text-sm uppercase outline-none focus:border-marca-400">
                    <button wire:click="aplicarCupon" class="rounded-xl bg-marca-600 hover:bg-marca-700 text-white font-bold px-4 py-2 text-sm transition">Aplicar</button>
                </div>
                @if ($cuponError) <p class="mt-1.5 text-xs text-red-600">{{ $cuponError }}</p> @endif
            @endif
        </div>

        {{-- Envío (el costo se ve ANTES de confirmar/pagar) --}}
        <div class="mt-3 rounded-2xl bg-white ring-1 ring-gray-100 p-5">
            <p class="text-sm font-semibold text-tinta mb-2.5">¿Cómo lo recibís?</p>
            <div class="space-y-2">
                @foreach ($envioMetodos as $clave => $m)
                    @php($etq = \App\Support\Envios::etiquetaCosto($clave, (int) $resumen['subtotal'], (bool) $resumen['envio_gratis']))
                    @php($aclara = \App\Support\Envios::aclaracion($clave))
                    <label class="flex items-start justify-between gap-3 rounded-xl border-2 px-3.5 py-2.5 cursor-pointer transition {{ $envioMetodo === $clave ? 'border-marca-400 bg-marca-50' : 'border-gray-200 hover:border-gray-300' }}">
                        <span class="flex items-start gap-2.5">
                            <input type="radio" wire:model.live="envioMetodo" value="{{ $clave }}" class="mt-0.5 text-marca-600 focus:ring-marca-400">
                            <span>
                                <span class="block text-sm font-medium text-tinta">{{ $m['label'] }}</span>
                                @if ($aclara)
                                    <span class="block text-[11px] text-gray-500 mt-0.5 leading-snug">{{ $aclara }}</span>
                                @endif
                            </span>
                        </span>
                        <span class="text-sm font-bold shrink-0 {{ $etq === 'Gratis' ? 'text-lima-600' : 'text-tinta' }}">{{ $etq }}</span>
                    </label>
                @endforeach
            </div>
            @if (\App\Support\Envios::requiereDireccion($envioMetodo))
                <div class="mt-3 grid grid-cols-1 sm:grid-cols-[1fr_8rem] gap-2">
                    <div>
                        <input type="text" wire:model="envioDireccion" maxlength="255" placeholder="Calle, número, piso/depto, localidad"
                               class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('envioDireccion') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <input type="text" wire:model="envioCp" maxlength="10" placeholder="CP"
                           class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                </div>
            @endif
        </div>

        {{-- DNI: ARCA exige identificar al comprador desde cierto monto (config arca.monto_identificacion). --}}
        @if ($pideDni)
            <div class="mt-3 rounded-2xl bg-white ring-1 ring-gray-200 p-4">
                <label for="dni" class="block text-sm font-semibold text-tinta">DNI del comprador</label>
                <p class="text-xs text-gray-500 mb-2">Por normativa de ARCA, en compras de este monto la factura tiene que llevar tu DNI.</p>
                <input id="dni" type="text" inputmode="numeric" wire:model="dni" maxlength="11" placeholder="Ej.: 30123456" autocomplete="off"
                       class="w-full sm:w-56 rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                @error('dni') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif

        {{-- Resumen --}}
        <div class="mt-3 rounded-2xl bg-marca-50 ring-1 ring-marca-100 p-5">
            @if ($resumen['descuento'] > 0 || $resumen['envio_gratis'])
                <div class="space-y-1 text-sm border-b border-marca-100 pb-3 mb-3">
                    <div class="flex justify-between text-gray-600"><span>Subtotal</span><span>${{ number_format($resumen['subtotal'], 0, ',', '.') }}</span></div>
                    @if ($resumen['descuento'] > 0)
                        <div class="flex justify-between text-lima-700 font-semibold"><span>Descuento ({{ $resumen['cupon']->codigo }})</span><span>− ${{ number_format($resumen['descuento'], 0, ',', '.') }}</span></div>
                    @endif
                    @if ($resumen['envio_gratis'])
                        <div class="flex justify-between text-lima-700 font-semibold"><span>Envío</span><span>¡Gratis! 🎉</span></div>
                    @endif
                </div>
            @endif
            @if ($envioCosto > 0)
                <div class="flex justify-between text-sm text-gray-600 mb-1">
                    <span>Envío ({{ \App\Support\Envios::label($envioMetodo) }})</span>
                    <span>${{ number_format($envioCosto, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-tinta">Total {{ $envioCosto > 0 ? 'con envío' : 'estimado' }}</span>
                <span class="text-2xl font-extrabold text-marca-700">${{ number_format($totalConEnvio, 0, ',', '.') }}</span>
            </div>
            <p class="mt-1 text-xs text-gray-500">Precios finales con IVA incluido. El pedido es una <strong>solicitud sujeta a confirmación</strong> de stock.</p>

            @if ($saldoPendiente > 0)
                @php($simbSaldo = $monedaSaldo === 'USD' ? 'US$ ' : '$')
                <div class="mt-3 rounded-xl bg-amber-50 ring-1 ring-amber-200 px-3 py-2.5 text-sm text-amber-800">
                    💳 Recordá que tenés un <strong>saldo pendiente de {{ $simbSaldo }}{{ number_format($saldoPendiente, $monedaSaldo === 'USD' ? 2 : 0, ',', '.') }}</strong>. Podés confirmar igual; coordiná el pago con tu vendedor.
                </div>
            @endif

            @guest
                {{-- Retail: navegar y armar el carrito es libre; para ENVIAR el pedido hay que identificarse. --}}
                <div class="mt-4 rounded-xl bg-white ring-1 ring-marca-100 p-4 text-center">
                    <p class="text-sm font-semibold text-tinta">Para enviar tu pedido, iniciá sesión o creá tu cuenta.</p>
                    <p class="mt-1 text-xs text-gray-500">Tu carrito se guarda: al volver, seguís donde estabas.</p>
                    <a href="{{ route('registro') }}" wire:navigate
                       class="mt-3 inline-flex items-center justify-center w-full rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold py-3 text-sm shadow-sm shadow-lima-500/30 transition">
                        Crear cuenta y enviar el pedido
                    </a>
                    <a href="{{ route('login') }}" wire:navigate
                       class="mt-2 inline-flex items-center justify-center w-full rounded-xl border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold py-2.5 text-sm transition">
                        Ya tengo cuenta: ingresar
                    </a>
                </div>
            @endguest

            @auth
            {{-- Método de pago + nota (circuito de compra) --}}
            <div class="mt-4 space-y-3">
                <div>
                    <label class="block text-sm font-semibold text-tinta mb-1">Método de pago</label>
                    <select wire:model="metodoPago" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @foreach ($this->metodosDisponibles() as $clave => $label)
                            <option value="{{ $clave }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-tinta mb-1">Nota <span class="font-normal text-gray-400">(opcional)</span></label>
                    <textarea wire:model="nota" rows="2" maxlength="1000"
                        class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400"
                        placeholder="Si necesitás factura anticipada (retenciones), transporte, quién retira, seguro de la mercadería…"></textarea>
                </div>
            </div>

            {{-- Cartel de condiciones (solo con reservas activas): el cliente lo acepta para enviar. --}}
            @if ($reservasActivas)
                <div class="mt-4 rounded-xl bg-white ring-1 ring-marca-100 p-3.5 text-sm">
                    <p class="font-bold text-tinta">{{ $condicionesTitulo }}</p>
                    <p class="mt-1 text-gray-600 whitespace-pre-line leading-relaxed">{{ $condicionesTexto }}</p>
                    <label class="mt-3 flex items-start gap-2 cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="aceptaCondiciones" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-lima-600 focus:ring-lima-500">
                        <span class="font-semibold text-tinta">Entendí y acepto las condiciones</span>
                    </label>
                    @error('aceptaCondiciones') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <button type="button" wire:click="confirmar" wire:loading.attr="disabled"
                @if ($reservasActivas) @disabled(! $aceptaCondiciones) @endif
                class="mt-4 w-full rounded-xl bg-lima-500 hover:bg-lima-600 active:scale-[.99] disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold py-3 text-sm shadow-sm shadow-lima-500/30 transition">
                <span wire:loading.remove wire:target="confirmar">Confirmar pedido</span>
                <span wire:loading wire:target="confirmar">Generando tu pedido…</span>
            </button>
            <p class="mt-2 text-center text-[11px] text-gray-400">Al confirmar, generamos tu pedido y un asesor te confirma stock y cierre. Vas a poder descargar el detalle en Excel.</p>
            @endauth
        </div>
    @endif
</div>

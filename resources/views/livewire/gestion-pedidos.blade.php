{{-- Live: la lista se refresca sola cada 30s (se pausa si hay un modal abierto para
     no pisar lo que se está tipeando). Así entran los pedidos nuevos sin recargar. --}}
<div class="mx-auto max-w-6xl px-4 py-8" @if (! $envioId && ! $cancelarId) wire:poll.30s @endif>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-display text-2xl font-bold text-tinta">Pedidos</h1>
        <select wire:model.live="filtroEstado" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
            <option value="">Todos los estados</option>
            @foreach ($estados as $clave => $label)
                <option value="{{ $clave }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    {{-- Alerta: encomiendas enviadas pendientes de confirmar recepción --}}
    @if ($pendientesRecepcion > 0)
        <div class="mt-4 rounded-xl bg-amber-50 ring-1 ring-amber-200 text-amber-800 px-4 py-3 text-sm font-semibold">
            🚚 Hay <strong>{{ $pendientesRecepcion }}</strong> {{ $pendientesRecepcion === 1 ? 'encomienda enviada' : 'encomiendas enviadas' }} pendientes de confirmar recepción.
            @if ($esVendedor) Confirmá con tu cliente si la recibió. @endif
            <button wire:click="$set('filtroEstado', 'enviado')" class="ml-1 underline">Ver</button>
        </div>
    @endif

    {{-- Alerta: solicitudes de cancelación del cliente sin resolver --}}
    @if ($solicitudesCancelacion > 0)
        <div class="mt-3 rounded-xl bg-red-50 ring-1 ring-red-200 text-red-800 px-4 py-3 text-sm font-semibold">
            🚫 Hay <strong>{{ $solicitudesCancelacion }}</strong> {{ $solicitudesCancelacion === 1 ? 'pedido con una solicitud' : 'pedidos con solicitudes' }} de cancelación del cliente sin resolver.
        </div>
    @endif

    {{-- Alerta: pagos notificados por el cliente sin confirmar --}}
    @if ($pagosNotificados > 0)
        <div class="mt-3 rounded-xl bg-lima-50 ring-1 ring-lima-200 text-lima-800 px-4 py-3 text-sm font-semibold">
            💵 Hay <strong>{{ $pagosNotificados }}</strong> {{ $pagosNotificados === 1 ? 'pago notificado' : 'pagos notificados' }} por el cliente sin confirmar.
        </div>
    @endif

    @if ($pedidos->isEmpty())
        <p class="mt-10 text-center text-gray-500">No hay pedidos {{ $filtroEstado ? 'en ese estado' : 'todavía' }}.</p>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($pedidos as $pedido)
                <div wire:key="gp-{{ $pedido->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-tinta">{{ $pedido->numero }}
                                <span class="font-normal text-gray-400 text-sm">· {{ \Illuminate\Support\Str::title($pedido->razon_social) }} (N° {{ $pedido->cod_client }})</span>
                            </p>
                            <p class="text-xs text-gray-400">
                                {{ $pedido->created_at?->format('d/m/Y H:i') }} · {{ $pedido->lineas_count }} ítems · {{ $pedido->unidades }} u. · ${{ number_format($pedido->total, 0, ',', '.') }}
                                @if ($pedido->armado_inicio_at) · armado: {{ $pedido->armado_inicio_at->format('H:i') }}@if ($pedido->armado_fin_at)–{{ $pedido->armado_fin_at->format('H:i') }}@endif @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('gestion.pedido.excel', $pedido) }}"
                               class="inline-flex items-center gap-1.5 rounded-xl border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-2 text-xs transition" title="Descargar Excel del pedido">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                Excel
                            </a>
                            @if ($pedido->cancelado())
                                <span class="rounded-full bg-red-50 text-red-700 ring-1 ring-red-200 text-xs font-bold px-3 py-1"
                                    @if ($pedido->cancelado_motivo) title="Motivo: {{ $pedido->cancelado_motivo }}" @endif>✕ Cancelado</span>
                            @else
                                <span class="rounded-full bg-marca-50 text-marca-700 text-xs font-bold px-3 py-1">{{ $pedido->estadoLabel() }}</span>
                            @endif

                            @unless ($pedido->cancelado())
                                @if ($puedeEditar && $pedido->editable())
                                    <a href="{{ route('gestion.pedido.editar', $pedido) }}" wire:navigate
                                       class="rounded-xl border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-2 text-xs transition">✏️ Editar / armar</a>
                                @endif
                                @if ($puedeEditar && ! $pedido->subidoATango())
                                    <a href="{{ route('gestion.pedido.tango', $pedido) }}" wire:navigate
                                       class="rounded-xl border-2 border-gray-200 text-gray-600 hover:bg-gray-50 font-bold px-3 py-2 text-xs transition" title="Vista previa de la subida a Tango">👁 Tango</a>
                                @elseif ($pedido->subidoATango())
                                    <span class="inline-flex items-center gap-1 rounded-xl bg-gray-100 text-gray-500 font-bold px-3 py-2 text-xs" title="Ya está cargado en Tango. Para cambios, hacé un pedido nuevo.">🔒 En Tango</span>
                                @endif

                                @if ($pedido->estado === 'enviado')
                                    @if ($puedeEditar)
                                        <button wire:click="abrirEnvio({{ $pedido->id }})" class="rounded-xl border-2 border-marca-200 text-marca-700 hover:bg-marca-50 font-bold px-3 py-2 text-xs transition">📦 Guía</button>
                                    @endif
                                    @if ($puedeOperar)
                                        <button wire:click="confirmarRecepcion({{ $pedido->id }})" wire:confirm="¿Confirmás que el cliente recibió la encomienda?"
                                            class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-xs transition">✓ Recibido</button>
                                    @endif
                                @else
                                    @php($sig = $pedido->estadoSiguiente())
                                    @if ($sig && $puedeEditar)
                                        <button wire:click="avanzar({{ $pedido->id }})"
                                            class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-xs transition">
                                            → {{ $estados[$sig] }}
                                        </button>
                                    @elseif (! $sig)
                                        <span class="text-xs font-semibold text-lima-700">✓ {{ $pedido->recibido_at ? 'Recibido' : 'Finalizado' }}</span>
                                    @endif
                                @endif

                                {{-- Pago: lo marca el staff a mano (Dev/CEO o el vendedor del cliente). --}}
                                @if ($puedeOperar)
                                    @if ($pedido->pagado())
                                        <button wire:click="togglePagado({{ $pedido->id }})" wire:confirm="¿Marcar este pedido como NO pagado?"
                                            class="rounded-xl bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100 font-bold px-3 py-2 text-xs transition" title="Pagado — clic para revertir">💵 Pagado</button>
                                    @else
                                        <button wire:click="togglePagado({{ $pedido->id }})"
                                            class="rounded-xl border-2 border-emerald-200 text-emerald-700 hover:bg-emerald-50 font-bold px-3 py-2 text-xs transition">Marcar pagado</button>
                                    @endif
                                @endif

                                {{-- Cancelar: Dev/CEO o el vendedor del cliente, mientras no esté recibido. Deja rastro (motivo). --}}
                                @if ($puedeOperar && $pedido->estado !== 'recibido')
                                    <button wire:click="abrirCancelar({{ $pedido->id }})"
                                        class="rounded-xl border-2 border-red-200 text-red-600 hover:bg-red-50 font-bold px-3 py-2 text-xs transition">✕ Cancelar</button>
                                @endif
                            @endunless

                            {{-- Eliminar (soft-delete): solo Dev, SOLO para basura (prueba/duplicado). --}}
                            @if ($puedeEditar)
                                <button wire:click="eliminar({{ $pedido->id }})"
                                    wire:confirm="Eliminar OCULTA el pedido del listado (recuperable). Usalo solo para pedidos de prueba o duplicados. Para un pedido real que se cae, usá Cancelar. ¿Eliminar igual?"
                                    class="h-9 w-9 grid place-items-center rounded-xl text-gray-400 hover:bg-red-50 hover:text-red-600 transition" title="Eliminar (solo basura)">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Datos de envío --}}
                    @if ($pedido->guia || $pedido->transporte || $pedido->guia_foto)
                        <div class="mt-2 flex flex-wrap items-center gap-3 rounded-xl bg-gray-50 px-3 py-2 text-xs text-gray-600">
                            @if ($pedido->guia) <span><strong>Guía:</strong> {{ $pedido->guia }}</span> @endif
                            @if ($pedido->transporte) <span><strong>Transporte:</strong> {{ $pedido->transporte }}</span> @endif
                            @if ($pedido->guia_foto) <a href="{{ $pedido->fotoGuiaUrl() }}" target="_blank" class="text-marca-600 underline">Ver foto de la guía</a> @endif
                            @if ($pedido->recibido_at) <span class="text-lima-700">· Recibido {{ $pedido->recibido_at->format('d/m/Y') }} ({{ $pedido->recibido_por }})</span> @endif
                        </div>
                    @endif

                    {{-- Factura electrónica ARCA --}}
                    @if ($fac = $pedido->factura())
                        <div class="mt-2 rounded-xl px-3 py-2 text-xs {{ $fac->emitida() ? 'bg-green-50 text-green-800' : (in_array($fac->estado, ['error', 'rechazada']) ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-800') }}">
                            @if ($fac->emitida())
                                <strong>{{ $fac->tipoLabel() }} {{ $fac->numeroFormateado() }}</strong> · CAE {{ $fac->cae }}
                                @if ($fac->entorno !== 'produccion')<span class="font-bold">(PRUEBA)</span>@endif
                                · <a href="{{ route('gestion.factura.pdf', $fac) }}" target="_blank" class="underline font-bold">Ver PDF</a>
                            @elseif ($fac->estado === 'pendiente')
                                <strong>Factura:</strong> pendiente de emisión (se emite sola en el próximo minuto)
                            @else
                                <strong>Factura {{ $fac->estado === 'rechazada' ? 'RECHAZADA por ARCA' : 'con error' }}</strong> ({{ $fac->intentos }} intento/s): {{ \Illuminate\Support\Str::limit($fac->ultimo_error, 200) }}
                                <button type="button" wire:click="reintentarFactura({{ $fac->id }})" class="ml-1 underline font-bold">Reintentar</button>
                            @endif
                        </div>
                    @endif

                    {{-- Método de pago + nota del cliente (circuito de compra) --}}
                    @if ($pedido->metodo_pago || $pedido->nota)
                        <div class="mt-2 rounded-xl bg-gray-50 px-3 py-2 text-xs text-gray-600">
                            @if ($pedido->metodo_pago)<span><strong>Pago:</strong> {{ $pedido->metodoPagoLabel() }}@if ($pedido->metodo_pago === 'cuenta_corriente' && $pedido->cliente?->cc_dias_max) (hasta {{ $pedido->cliente->cc_dias_max }} días)@endif</span>@endif
                            @if ($pedido->nota)<p class="mt-0.5"><strong>Nota:</strong> {{ $pedido->nota }}</p>@endif
                        </div>
                    @endif

                    {{-- Pago notificado por el cliente (a confirmar) --}}
                    @if ($pedido->pagoNotificado() && ! $pedido->pagado())
                        <div class="mt-2 rounded-xl bg-lima-50 ring-1 ring-lima-200 px-3 py-2 text-xs text-lima-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>💵 <strong>Pago notificado</strong>@if ($pedido->pago_notificado_at) el {{ $pedido->pago_notificado_at->format('d/m/Y H:i') }}@endif@if ($pedido->pago_referencia) · Ref: {{ $pedido->pago_referencia }}@endif</span>
                                <a href="{{ route('archivo.pago', $pedido) }}" target="_blank" class="rounded-lg border border-lima-300 font-bold px-2 py-1 hover:bg-lima-100 whitespace-nowrap">Ver comprobante</a>
                            </div>
                            @if ($pedido->totalRetenciones() > 0)
                                <div class="mt-1">
                                    <strong>Retenciones:</strong>
                                    @foreach ($pedido->retenciones as $r){{ $r->tipoLabel() }} ${{ number_format($r->monto, 0, ',', '.') }}@if (! $loop->last) · @endif @endforeach
                                    → Neto <strong>${{ number_format($pedido->netoConRetenciones(), 0, ',', '.') }}</strong>
                                    @foreach (($pedido->retencion_comprobantes ?? []) as $i => $ruta)
                                        <a href="{{ route('archivo.retencion', [$pedido, $i]) }}" target="_blank" class="underline ml-1">cert.{{ $i + 1 }}</a>
                                    @endforeach
                                </div>
                            @endif
                            @if ($puedeOperar) <p class="mt-1">Confirmalo con el botón <strong>💵 Pagado</strong> de arriba.</p> @endif
                        </div>
                    @endif

                    {{-- Solicitud de cancelación del cliente (sin resolver) --}}
                    @if ($pedido->cancelacionSolicitada() && ! $pedido->cancelado())
                        <div class="mt-2 rounded-xl bg-amber-50 ring-1 ring-amber-200 px-3 py-2 text-xs text-amber-800">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>🚫 <strong>El cliente solicitó cancelar</strong>@if ($pedido->cancelacion_solicitada_at) el {{ $pedido->cancelacion_solicitada_at->format('d/m/Y H:i') }}@endif.@if ($pedido->cancelacion_solicitada_motivo) Motivo: {{ $pedido->cancelacion_solicitada_motivo }}@endif</span>
                                @if ($puedeOperar)
                                    <button wire:click="rechazarCancelacion({{ $pedido->id }})" wire:confirm="¿Rechazar la solicitud? El pedido sigue su curso normal."
                                        class="rounded-lg border border-amber-300 text-amber-800 font-bold px-3 py-1 hover:bg-amber-100 whitespace-nowrap">Rechazar solicitud</button>
                                @endif
                            </div>
                            @if ($puedeOperar) <p class="mt-1 text-amber-700">Para confirmarla, usá <strong>Cancelar</strong>.</p> @endif
                        </div>
                    @endif

                    {{-- Detalle de cancelación --}}
                    @if ($pedido->cancelado())
                        <div class="mt-2 rounded-xl bg-red-50 ring-1 ring-red-100 px-3 py-2 text-xs text-red-700">
                            <strong>Cancelado</strong>
                            @if ($pedido->cancelado_at) el {{ $pedido->cancelado_at->format('d/m/Y H:i') }} @endif
                            ({{ $pedido->cancelado_por }})@if ($pedido->cancelado_motivo) · {{ $pedido->cancelado_motivo }}@endif
                            @if ($pedido->subidoATango()) <span class="block mt-0.5 text-red-600 font-semibold">⚠ Ya estaba en Tango: anulalo a mano en el ERP si corresponde.</span> @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $pedidos->links() }}</div>
    @endif

    {{-- Modal datos de envío (Dev) --}}
    @if ($envioId)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrarEnvio" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta">Datos del envío</h3>
                    <button wire:click="cerrarEnvio" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">N° de guía</label>
                        <input type="text" wire:model="eGuia" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('eGuia') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Transporte (por dónde salió)</label>
                        <input type="text" wire:model="eTransporte" placeholder="ej. Andreani, Vía Cargo, retira…" class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400">
                        @error('eTransporte') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Foto de la guía (opcional)</label>
                        <input type="file" wire:model="eFoto" accept="image/*" class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
                        <div wire:loading wire:target="eFoto" class="mt-1 text-xs text-marca-600">Subiendo…</div>
                        @error('eFoto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="p-4 border-t border-gray-100 flex justify-end gap-2">
                    <button wire:click="cerrarEnvio" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Cancelar</button>
                    <button wire:click="guardarEnvio" wire:loading.attr="disabled" class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-5 py-2 text-sm transition">Guardar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal cancelar pedido (Dev) --}}
    @if ($cancelarId)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="cerrarCancelar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl">
                <div class="flex items-center justify-between p-4 border-b border-gray-100">
                    <h3 class="font-bold text-tinta">Cancelar pedido</h3>
                    <button wire:click="cerrarCancelar" class="h-8 w-8 grid place-items-center rounded-full hover:bg-gray-100 text-gray-500">✕</button>
                </div>
                <div class="p-4 space-y-4">
                    @if ($cancelTango)
                        <div class="rounded-xl bg-red-50 ring-1 ring-red-200 text-red-700 px-3 py-2.5 text-sm">
                            ⚠ <strong>Este pedido ya está cargado en Tango.</strong> Cancelarlo acá NO lo anula en el ERP:
                            si corresponde, anulalo a mano en Tango.
                        </div>
                    @endif
                    <p class="text-sm text-gray-600">Queda registrado como <strong>Cancelado</strong> (con el motivo). No se borra.</p>
                    <div>
                        <label class="block text-sm font-semibold text-tinta mb-1">Motivo de la cancelación</label>
                        <textarea wire:model="motivoCancel" rows="3" placeholder="ej. el cliente se arrepintió / sin stock / duplicado…"
                            class="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-marca-400"></textarea>
                        @error('motivoCancel') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="p-4 border-t border-gray-100 flex justify-end gap-2">
                    <button wire:click="cerrarCancelar" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm">Volver</button>
                    <button wire:click="cancelar" wire:loading.attr="disabled" class="rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-50 text-white font-bold px-5 py-2 text-sm transition">Confirmar cancelación</button>
                </div>
            </div>
        </div>
    @endif

    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1800)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Guardado ✓
    </div>
</div>

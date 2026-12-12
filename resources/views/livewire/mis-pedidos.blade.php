<div class="mx-auto max-w-4xl px-4 py-8">
    <h1 class="font-display text-2xl font-bold text-tinta">Mis pedidos</h1>

    @if (session('pedido_confirmado'))
        <div class="mt-4 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-4 flex items-start gap-3">
            <svg class="h-6 w-6 text-lima-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            <div>
                <p class="font-bold text-tinta">¡Pedido <span class="text-lima-700">{{ session('pedido_confirmado') }}</span> recibido!</p>
                <p class="text-sm text-gray-600">Es una solicitud sujeta a confirmación de stock. Un asesor lo revisa y te confirma disponibilidad y cierre.</p>
            </div>
        </div>
    @endif

    @if (session('aviso_cancelacion'))
        <div class="mt-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 p-4 text-sm text-amber-800">{{ session('aviso_cancelacion') }}</div>
    @endif

    @if (session('aviso_pago'))
        <div class="mt-4 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-4 text-sm text-lima-800">{{ session('aviso_pago') }}</div>
    @endif

    @if (session('mp_error'))
        <div class="mt-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 p-4 text-sm text-amber-800">{{ session('mp_error') }}</div>
    @endif

    @if (session('mp_retorno') === 'success')
        <div class="mt-4 rounded-2xl bg-lima-50 ring-1 ring-lima-200 p-4 text-sm text-lima-800">✅ ¡Gracias! Tu pago fue acreditado (o está terminando de procesarse). Apenas Mercado Pago nos confirme, el pedido figura como <strong>Pagado</strong>.</div>
    @elseif (session('mp_retorno') === 'pending')
        <div class="mt-4 rounded-2xl bg-amber-50 ring-1 ring-amber-200 p-4 text-sm text-amber-800">⏳ Tu pago quedó <strong>pendiente</strong> (medios offline demoran). Te avisamos apenas se acredite.</div>
    @elseif (session('mp_retorno') === 'failure')
        <div class="mt-4 rounded-2xl bg-red-50 ring-1 ring-red-200 p-4 text-sm text-red-700">El pago no se completó. Podés reintentarlo con el botón <strong>Pagar con Mercado Pago</strong> del pedido.</div>
    @endif

    @if ($pedidos->isEmpty())
        <div class="text-center py-20">
            <p class="text-5xl">📦</p>
            <p class="mt-4 text-lg font-semibold text-tinta">Todavía no hiciste pedidos</p>
            <a href="{{ route('productos') }}" wire:navigate class="mt-5 inline-block rounded-full bg-lima-500 hover:bg-lima-600 text-white font-bold px-6 py-2.5 text-sm transition">Ver catálogo</a>
        </div>
    @else
        <div class="mt-6 space-y-4">
            @foreach ($pedidos as $pedido)
                @php($claves = array_keys($estados))
                @php($idx = array_search($pedido->estado, $claves, true))
                <div wire:key="pedido-{{ $pedido->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="font-bold text-tinta">Pedido {{ $pedido->numero }}</p>
                            <p class="text-xs text-gray-400">{{ $pedido->created_at?->format('d/m/Y H:i') }} · {{ $pedido->lineas_count }} ítems · {{ $pedido->unidades }} u.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($pedido->pagado())
                                <span class="rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 text-xs font-bold px-3 py-1">💵 Pagado</span>
                            @endif
                            @if ($pedido->cancelado())
                                <span class="rounded-full bg-red-50 text-red-700 ring-1 ring-red-200 text-xs font-bold px-3 py-1">✕ Cancelado</span>
                            @else
                                <span class="rounded-full bg-marca-50 text-marca-700 text-xs font-bold px-3 py-1">{{ $pedido->estadoLabel() }}</span>
                            @endif
                        </div>
                    </div>

                    @if ($pedido->cancelado())
                        <div class="mt-4 rounded-xl bg-red-50 ring-1 ring-red-100 px-4 py-3 text-sm text-red-700">
                            Este pedido fue <strong>cancelado</strong>@if ($pedido->cancelado_at) el {{ $pedido->cancelado_at->format('d/m/Y') }}@endif.
                            Si lo necesitás, podés volver a armarlo con <strong>“Volver a pedir”</strong>.
                        </div>
                    @else
                        {{-- Stepper de estados --}}
                        <div class="mt-4 flex items-center">
                            @foreach ($estados as $clave => $label)
                                @php($i = $loop->index)
                                <div class="flex items-center {{ ! $loop->last ? 'flex-1' : '' }}">
                                    <div class="h-6 w-6 shrink-0 grid place-items-center rounded-full text-[11px] font-bold {{ $i <= $idx ? 'bg-lima-500 text-white' : 'bg-gray-200 text-gray-400' }}">
                                        @if ($i < $idx) ✓ @else {{ $i + 1 }} @endif
                                    </div>
                                    @if (! $loop->last)
                                        <div class="flex-1 h-0.5 mx-1 {{ $i < $idx ? 'bg-lima-500' : 'bg-gray-200' }}"></div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-1 flex justify-between gap-1 text-[9px] leading-tight text-gray-400">
                            @foreach ($estados as $label)
                                <span class="flex-1 text-center">{{ $label }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if ($pedido->cancelacionSolicitada() && ! $pedido->cancelado())
                        <div class="mt-3 rounded-xl bg-amber-50 ring-1 ring-amber-100 px-4 py-2.5 text-xs text-amber-800">
                            ⏳ Pediste la <strong>cancelación</strong> de este pedido. Nuestro equipo la está revisando y te vamos a avisar.
                        </div>
                    @endif

                    @if ($pedido->metodo_pago || $pedido->nota || $pedido->envio_metodo)
                        <div class="mt-3 rounded-xl bg-gray-50 px-4 py-2.5 text-xs text-gray-600">
                            @if ($pedido->metodo_pago)<span><strong>Pago:</strong> {{ $pedido->metodoPagoLabel() }}</span>@endif
                            @if (($fac = $pedido->factura()) && $fac->emitida())
                                <span class="ml-2"><strong>Factura:</strong> <a href="{{ route('factura.cliente', $fac) }}" target="_blank" class="underline font-bold">{{ $fac->letra() }} {{ $fac->numeroFormateado() }} (PDF)</a></span>
                            @endif
                            @if ($pedido->envio_metodo)
                                <span class="ml-2"><strong>Entrega:</strong> {{ \App\Support\Envios::label($pedido->envio_metodo) }}@if ($pedido->envio_costo > 0) (${{ number_format($pedido->envio_costo, 0, ',', '.') }})@endif</span>
                            @endif
                            @if ($pedido->nota)<p class="mt-0.5"><strong>Tu nota:</strong> {{ $pedido->nota }}</p>@endif
                        </div>
                    @endif

                    {{-- Pago online pendiente: reintento del Checkout Pro --}}
                    @if ($pedido->metodo_pago === 'mercadopago' && ! $pedido->pagado() && ! $pedido->cancelado() && \App\Support\MercadoPago::habilitado())
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-sky-50 ring-1 ring-sky-100 px-4 py-2.5">
                            <p class="text-xs text-sky-800">Este pedido se paga online y todavía no está acreditado.</p>
                            <button wire:click="pagarMp({{ $pedido->id }})" wire:loading.attr="disabled"
                                class="rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold px-4 py-2 text-xs transition">
                                Pagar con Mercado Pago →
                            </button>
                        </div>
                    @endif

                    @if ($pedido->pagoNotificado() && ! $pedido->pagado())
                        <div class="mt-3 rounded-xl bg-lima-50 ring-1 ring-lima-100 px-4 py-2.5 text-xs text-lima-800">
                            💵 <strong>Pago notificado</strong>@if ($pedido->pago_notificado_at) el {{ $pedido->pago_notificado_at->format('d/m/Y') }}@endif — nuestro equipo lo está confirmando.
                            @if ($pedido->totalRetenciones() > 0) Retenciones: −${{ number_format($pedido->totalRetenciones(), 0, ',', '.') }} · Neto: ${{ number_format($pedido->netoConRetenciones(), 0, ',', '.') }}.@endif
                        </div>
                    @endif

                    {{-- Envío y confirmación de recepción --}}
                    @if ($pedido->estado === 'enviado' || $pedido->recibido_at)
                        <div class="mt-4 rounded-xl bg-marca-50 ring-1 ring-marca-100 px-4 py-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-marca-800">
                                @if ($pedido->guia) <span><strong>Guía:</strong> {{ $pedido->guia }}</span> @endif
                                @if ($pedido->transporte) <span><strong>Transporte:</strong> {{ $pedido->transporte }}</span> @endif
                                @if ($pedido->guia_foto) <a href="{{ $pedido->fotoGuiaUrl() }}" target="_blank" class="underline">Ver foto de la guía</a> @endif
                            </div>
                            @if ($pedido->estado === 'enviado')
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs text-marca-700">Cuando recibas el paquete, confirmalo para cerrar el pedido.</p>
                                    <button wire:click="confirmarRecepcion({{ $pedido->id }})" wire:confirm="¿Confirmás que recibiste este pedido?"
                                        class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-xs transition">✓ Confirmar que lo recibí</button>
                                </div>
                            @else
                                <p class="mt-1 text-xs text-lima-700 font-semibold">✓ Recepción confirmada el {{ $pedido->recibido_at->format('d/m/Y') }}.</p>
                            @endif
                        </div>
                    @endif

                    {{-- Vigencia del precio / reserva (48 hs). --}}
                    @if (\App\Support\Reservas::activo())
                        @if (! $pedido->cancelado() && ! $pedido->pagado() && ! $pedido->subidoATango() && ! $pedido->pagoNotificado())
                            @if ($pedido->finalizado())
                                <div class="mt-3 rounded-xl px-4 py-2.5 text-xs {{ $pedido->porVencer() ? 'bg-red-50 ring-1 ring-red-200 text-red-700' : 'bg-marca-50 ring-1 ring-marca-100 text-marca-800' }}">
                                    @if ($pedido->porVencer())
                                        ⏰ <strong>¡Atención!</strong> Te quedan menos de 12 horas para abonar. El precio y el stock están reservados hasta el <strong>{{ $pedido->vigenciaVence()->format('d/m/Y H:i') }}</strong>; pasado ese plazo se liberan.
                                    @else
                                        ⏳ Precio y stock <strong>reservados</strong> hasta el <strong>{{ $pedido->vigenciaVence()->format('d/m/Y H:i') }}</strong>. Si no abonás antes, los artículos se liberan y podés volver a armar tu pedido cuando quieras.
                                    @endif
                                </div>
                            @elseif (in_array($pedido->estado, ['en_espera', 'en_armado', 'en_chequeo'], true))
                                <div class="mt-3 rounded-xl bg-marca-50 ring-1 ring-marca-100 px-4 py-2.5 text-xs text-marca-800">
                                    ⏳ Estamos preparando tu pedido. Cuando esté <strong>listo para abonar</strong> te avisamos, y desde ahí tenés 48 horas con el precio y el stock reservados.
                                </div>
                            @endif
                        @endif
                    @elseif ($pedido->reajustado())
                        <div class="mt-3 rounded-xl bg-amber-50 ring-1 ring-amber-100 px-4 py-2.5 text-xs text-amber-800">
                            ⚠ El precio se <strong>actualizó por la variación del dólar</strong> el {{ $pedido->reajustado_at->format('d/m/Y') }}. El total vigente es el de abajo.
                        </div>
                    @elseif (! $pedido->pagado() && $pedido->sujetoAReajuste())
                        <div class="mt-3 rounded-xl bg-marca-50 ring-1 ring-marca-100 px-4 py-2.5 text-xs text-marca-800">
                            ⏳ Precio garantizado hasta el <strong>{{ $pedido->vigenciaVence()->format('d/m/Y H:i') }}</strong>. Si no abonás antes y el dólar varía más de 10%, el precio se actualiza.
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <span class="text-lg font-extrabold text-marca-700">${{ number_format($pedido->total, 0, ',', '.') }}</span>
                        <div class="flex items-center gap-2">
                            @if (! $pedido->cancelado() && $pedido->estado === 'en_espera')
                                <button wire:click="cancelar({{ $pedido->id }})" wire:confirm="¿Seguro que querés cancelar este pedido? Esta acción no se puede deshacer."
                                    class="rounded-xl border-2 border-red-200 text-red-600 hover:bg-red-50 font-bold px-4 py-2 text-xs transition">
                                    Cancelar pedido
                                </button>
                            @elseif ($pedido->puedeSolicitarCancelacion())
                                <button wire:click="abrirSolicitud({{ $pedido->id }})"
                                    class="rounded-xl border-2 border-red-200 text-red-600 hover:bg-red-50 font-bold px-4 py-2 text-xs transition">
                                    Solicitar cancelación
                                </button>
                            @endif
                            @if (! $pedido->cancelado() && ! $pedido->pagado() && ! $pedido->pagoNotificado())
                                <button wire:click="abrirPago({{ $pedido->id }})"
                                    class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-xs transition">
                                    💵 Notificar pago
                                </button>
                            @endif
                            <button wire:click="volverAPedir({{ $pedido->id }})"
                                class="rounded-xl border-2 border-marca-200 text-marca-700 bg-marca-50 hover:bg-marca-100 font-bold px-4 py-2 text-xs transition">
                                Volver a pedir
                            </button>
                            <a href="{{ route('pedido.excel', $pedido) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-tinta hover:bg-tinta/90 text-white font-bold px-4 py-2 text-xs transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                                Descargar Excel
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal: solicitar cancelación de un pedido ya en armado (no cancela solo: avisa al staff) --}}
    @if ($solicitandoId)
        <div class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4" wire:key="modal-solicitud">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="font-display text-lg font-bold text-tinta">Solicitar cancelación</h3>
                <p class="mt-1 text-sm text-gray-600">Tu pedido ya está en preparación, así que no se cancela solo: le avisamos a nuestro equipo para que lo gestione y te confirme.</p>
                <label class="mt-4 block text-sm font-semibold text-tinta">Motivo <span class="font-normal text-gray-400">(opcional)</span></label>
                <textarea wire:model="motivoSolicitud" rows="3" maxlength="255"
                    class="mt-1 w-full rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400" placeholder="Contanos por qué querés cancelarlo…"></textarea>
                <div class="mt-5 flex justify-end gap-2">
                    <button wire:click="cerrarSolicitud" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm hover:bg-gray-50">No, volver</button>
                    <button wire:click="enviarSolicitud" class="rounded-xl bg-red-500 hover:bg-red-600 text-white font-bold px-4 py-2 text-sm">Enviar solicitud</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: notificar pago (comprobante + retenciones) --}}
    @if ($pagandoId)
        @php($pedidoPago = $pedidos->firstWhere('id', $pagandoId))
        @php($totalRet = collect($retenciones)->sum(fn ($r) => (int) ($r['monto'] ?? 0)))
        <div class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4 overflow-y-auto" wire:key="modal-pago">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl my-8">
                <h3 class="font-display text-lg font-bold text-tinta">Notificar pago</h3>
                <p class="mt-1 text-sm text-gray-600">Subí el comprobante de la transferencia. Si sos agente de retención, cargá las retenciones con su certificado.</p>

                <label class="mt-4 block text-sm font-semibold text-tinta">Comprobante de pago <span class="text-red-500">*</span></label>
                <input type="file" wire:model="pagoComprobante" accept="image/*,application/pdf" class="mt-1 w-full text-sm">
                <div wire:loading wire:target="pagoComprobante" class="mt-1 text-xs text-gray-400">Subiendo…</div>
                @error('pagoComprobante') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-gray-400">Una foto clara o el PDF del comprobante alcanza. No hace falta escribir ningún número.</p>

                <div class="mt-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-tinta">Retenciones <span class="font-normal text-gray-400">(si aplicás)</span></span>
                        <button type="button" wire:click="agregarRetencion" class="text-xs font-bold text-marca-700 hover:underline">+ Agregar</button>
                    </div>
                    @forelse ($retenciones as $i => $ret)
                        <div class="mt-2 flex items-center gap-2" wire:key="ret-{{ $i }}">
                            <select wire:model="retenciones.{{ $i }}.tipo" class="rounded-lg border-2 border-gray-200 px-2 py-1.5 text-sm">
                                <option value="suss">SUSS</option>
                                <option value="iibb">IIBB</option>
                                <option value="iva">IVA</option>
                                <option value="ganancias">Ganancias</option>
                            </select>
                            <input type="number" min="1" step="1" wire:model="retenciones.{{ $i }}.monto" placeholder="Monto $"
                                class="flex-1 rounded-lg border-2 border-gray-200 px-2 py-1.5 text-sm">
                            <button type="button" wire:click="quitarRetencion({{ $i }})" class="text-gray-400 hover:text-red-600">✕</button>
                        </div>
                        @error("retenciones.{$i}.monto") <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @empty
                        <p class="mt-1 text-xs text-gray-400">Sin retenciones. Si sos agente de retención, agregá las que correspondan.</p>
                    @endforelse

                    @if (count($retenciones) > 0)
                        <label class="mt-3 block text-sm font-semibold text-tinta">Comprobantes de retención</label>
                        <input type="file" wire:model="retComprobantes" accept="image/*,application/pdf" multiple class="mt-1 w-full text-sm">
                        <div wire:loading wire:target="retComprobantes" class="mt-1 text-xs text-gray-400">Subiendo…</div>
                        @error('retComprobantes.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    @endif
                </div>

                @if ($pedidoPago)
                    <div class="mt-4 rounded-xl bg-gray-50 px-3 py-2 text-sm">
                        <div class="flex justify-between text-gray-600"><span>Total</span><span>${{ number_format($pedidoPago->total, 0, ',', '.') }}</span></div>
                        @if ($totalRet > 0)
                            <div class="flex justify-between text-amber-700"><span>Retenciones</span><span>− ${{ number_format($totalRet, 0, ',', '.') }}</span></div>
                            <div class="mt-1 flex justify-between border-t pt-1 font-bold text-tinta"><span>Neto a pagar</span><span>${{ number_format(max(0, $pedidoPago->total - $totalRet), 0, ',', '.') }}</span></div>
                        @endif
                    </div>
                @endif

                <div class="mt-5 flex justify-end gap-2">
                    <button wire:click="cerrarPago" class="rounded-xl border-2 border-gray-200 text-gray-600 font-bold px-4 py-2 text-sm hover:bg-gray-50">Cancelar</button>
                    <button wire:click="enviarPago" wire:loading.attr="disabled" wire:target="enviarPago,pagoComprobante,retComprobantes"
                        class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-sm disabled:opacity-50">
                        <span wire:loading.remove wire:target="enviarPago">Notificar pago</span>
                        <span wire:loading wire:target="enviarPago">Enviando…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

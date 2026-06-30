<div class="mx-auto max-w-5xl px-4 py-6">
    @php $ec = ['solicitada'=>'bg-marca-50 text-marca-700','autorizada'=>'bg-lima-50 text-lima-700','recibida'=>'bg-amber-50 text-amber-700','resuelta'=>'bg-gray-100 text-gray-600','rechazada'=>'bg-red-50 text-red-600','cancelada'=>'bg-gray-100 text-gray-500']; @endphp

    <div class="flex items-center justify-between gap-2 flex-wrap">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Devoluciones</h1>
            <p class="text-sm text-gray-500">Solicitudes de los clientes (RMA).</p>
        </div>
        <select wire:model.live="filtro" class="rounded-xl border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
            <option value="">Todas</option>
            @foreach ($estados as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
    </div>

    <div class="mt-4 space-y-2">
        @forelse ($rmas as $r)
            <div wire:key="rma-{{ $r->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-bold text-tinta">{{ $r->numero }}
                            <span class="font-normal text-gray-500 text-sm">· {{ \Illuminate\Support\Str::title($r->razon_social) }} <span class="text-gray-400">({{ $r->cod_client }})</span></span>
                        </p>
                        <p class="text-xs text-gray-400">
                            @if ($r->n_comp){{ ucfirst($r->empresa) }} · {{ $r->t_comp }} {{ $r->n_comp }} · {{ $r->fecha_factura?->format('d/m/Y') }}@else Sin factura asociada @endif
                        </p>
                        <ul class="mt-1.5 space-y-0.5">
                            @forelse ($r->lineas as $l)
                                <li class="text-sm text-gray-700">{{ rtrim(rtrim(number_format($l->cantidad, 2, ',', '.'), '0'), ',') }}× {{ $l->descripcion }}
                                    <span class="text-xs text-gray-400">— {{ $l->motivoLabel() }} · pide {{ $l->resolucionPrefLabel() }}@if($l->resolucionFinalLabel()) · <span class="text-tinta font-medium">{{ $l->resolucionFinalLabel() }}</span>@endif</span>
                                </li>
                            @empty
                                <li class="text-sm text-gray-700">{{ $r->articulo }} <span class="text-xs text-gray-400">— {{ $r->motivo }}</span></li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="shrink-0 flex flex-col items-end gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $ec[$r->estado] ?? '' }}">{{ $r->estadoLabel() }}</span>
                        @if ($esDev)
                            <button wire:click="gestionar({{ $r->id }})" class="rounded-lg bg-tinta text-white text-xs font-semibold px-3 py-1.5 hover:bg-black transition">Gestionar</button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <p class="text-center text-gray-400 py-12">No hay devoluciones{{ $filtro ? ' en este estado' : '' }}.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $rmas->links() }}</div>

    {{-- ===== Modal de gestión ===== --}}
    @if ($edit)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4" wire:key="modal-{{ $edit->id }}">
            <div wire:click="cerrar" class="absolute inset-0 bg-tinta/50"></div>
            <div class="relative w-full max-w-lg max-h-[88vh] overflow-y-auto rounded-2xl bg-white shadow-2xl p-5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-tinta text-lg">{{ $edit->numero }} · <span class="font-normal">{{ \Illuminate\Support\Str::title($edit->razon_social) }}</span></h2>
                        <p class="text-xs text-gray-400">
                            @if ($edit->n_comp){{ ucfirst($edit->empresa) }} · {{ $edit->t_comp }} {{ $edit->n_comp }} · {{ $edit->fecha_factura?->format('d/m/Y') }}@endif
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $ec[$edit->estado] ?? '' }}">{{ $edit->estadoLabel() }}</span>
                </div>

                {{-- Radar anti-abuso --}}
                @if ($tasa)
                    @php $alerta = $tasa['facturas'] > 0 && $tasa['reclamos'] >= max(3, $tasa['facturas'] * 0.3); @endphp
                    <div class="mt-2 text-xs {{ $alerta ? 'text-red-600 font-semibold' : 'text-gray-400' }}">
                        Historial del cliente: {{ $tasa['reclamos'] }} reclamo(s) sobre {{ $tasa['facturas'] }} factura(s).{{ $alerta ? ' ⚠ Revisar.' : '' }}
                    </div>
                @endif

                {{-- Líneas reclamadas --}}
                <div class="mt-3 space-y-2">
                    @foreach ($edit->lineas as $l)
                        <div wire:key="el-{{ $l->id }}" class="rounded-xl ring-1 ring-gray-100 p-3">
                            <p class="text-sm font-medium text-tinta">{{ rtrim(rtrim(number_format($l->cantidad, 2, ',', '.'), '0'), ',') }}× {{ $l->descripcion }}</p>
                            <p class="text-xs text-gray-500 mt-0.5"><strong>{{ $l->motivoLabel() }}.</strong> {{ $l->motivo_texto }}</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">El cliente pide: {{ $l->resolucionPrefLabel() }}</p>
                            @if ($montos && ($montos['lineas'][$l->id] ?? null) !== null)
                                <p class="text-[11px] text-gray-500 mt-0.5">Pagado s/factura: <strong>$ {{ number_format($montos['lineas'][$l->id], 2, ',', '.') }}</strong></p>
                            @endif

                            @if ($edit->estado === 'recibida')
                                <div class="mt-2">
                                    <label class="block text-[11px] font-semibold text-gray-500 mb-1">Resolución final</label>
                                    <select wire:model="eResol.{{ $l->id }}" class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                                        @foreach ($resoluciones as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                    </select>
                                </div>
                            @elseif ($l->resolucionFinalLabel())
                                <p class="text-[11px] text-tinta font-medium mt-0.5">Resuelto: {{ $l->resolucionFinalLabel() }}</p>
                            @endif
                        </div>
                    @endforeach
                    @error('eResol') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Fotos de evidencia --}}
                @if ($edit->fotosUrls())
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($edit->fotosUrls() as $u)<a href="{{ $u }}" target="_blank"><img src="{{ $u }}" class="h-16 w-16 rounded-lg object-cover ring-1 ring-gray-100"></a>@endforeach
                    </div>
                @endif

                @if ($edit->recibido_at)
                    <p class="mt-2 text-[11px] text-gray-400">Producto recibido el {{ $edit->recibido_at->format('d/m/Y H:i') }}@if($edit->recibido_por) por {{ $edit->recibido_por }}@endif.</p>
                @endif

                {{-- Resolución: monto a acreditar (lo pagado, NO recalculado) + referencia obligatoria --}}
                @if ($edit->estado === 'recibida')
                    <div class="mt-3 rounded-xl bg-lima-50 ring-1 ring-lima-100 p-3">
                        @if ($montos)
                            <p class="text-sm text-tinta"><strong>Monto según factura (lo que se pagó):</strong> $ {{ number_format($montos['total'], 2, ',', '.') }}</p>
                            <p class="text-[11px] text-gray-500">Es el importe a acreditar en la nota de crédito — el precio pagado en su momento, no se recalcula al actual.</p>
                        @endif
                        <div class="mt-2">
                            <label class="block text-xs font-semibold text-gray-500 mb-1">N° de nota de crédito / remito del reemplazo</label>
                            <input type="text" wire:model="eRef" placeholder="ej. NC A 0001-00001234 / Remito 0001-0005678"
                                class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                            @error('eRef') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @elseif ($edit->resolucion_ref)
                    <p class="mt-3 text-[11px] text-gray-500">Resuelto con referencia: <strong>{{ $edit->resolucion_ref }}</strong></p>
                @endif

                {{-- Nota / respuesta --}}
                <div class="mt-3">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Nota para el cliente</label>
                    <textarea wire:model="eNota" rows="2" class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400 resize-none" placeholder="Respuesta / motivo del rechazo"></textarea>
                    @error('eNota') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Acciones según el estado --}}
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @if ($edit->estado === 'solicitada')
                        <button wire:click="autorizar" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-sm transition">Autorizar</button>
                        <button wire:click="rechazar" class="rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-bold px-4 py-2 text-sm transition">Rechazar</button>
                    @elseif ($edit->estado === 'autorizada')
                        <button wire:click="marcarRecibida" class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold px-4 py-2 text-sm transition">Marcar producto recibido</button>
                        <button wire:click="rechazar" class="rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-bold px-4 py-2 text-sm transition">Rechazar</button>
                    @elseif ($edit->estado === 'recibida')
                        <button wire:click="resolver" class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-sm transition">Resolver (NC / reemplazo)</button>
                    @else
                        <p class="text-xs text-gray-400">Esta solicitud ya está {{ mb_strtolower($edit->estadoLabel()) }}.</p>
                    @endif
                    <button wire:click="cerrar" class="ml-auto text-sm text-gray-400 hover:text-gray-600">Cerrar</button>
                </div>
            </div>
        </div>
    @endif

    <div x-data="{ show: false }" x-on:guardado.window="show = true; setTimeout(() => show = false, 1800)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">Guardado ✓</div>
</div>

<div class="mx-auto max-w-2xl px-4 py-8">
    @php $ec = ['solicitada'=>'bg-marca-50 text-marca-700','autorizada'=>'bg-lima-50 text-lima-700','recibida'=>'bg-amber-50 text-amber-700','resuelta'=>'bg-gray-100 text-gray-600','rechazada'=>'bg-red-50 text-red-600','cancelada'=>'bg-gray-100 text-gray-500']; @endphp

    <div class="flex items-center justify-between gap-2">
        <div>
            <h1 class="font-display text-2xl font-bold text-tinta">Devoluciones y cambios</h1>
            <p class="text-sm text-gray-500">Elegí una factura, marcá el artículo y seguí el estado.</p>
        </div>
        @if ($activo && ! $form && ! $limite)
            <button wire:click="abrir" class="shrink-0 rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-4 py-2 text-sm transition">+ Solicitar</button>
        @endif
    </div>

    @unless ($activo)
        <div class="mt-3 rounded-xl bg-gray-100 text-gray-600 text-sm px-3 py-2">Las devoluciones están momentáneamente deshabilitadas. Comunicate con tu vendedor.</div>
    @endunless

    @if ($limite && ! $form)
        <div class="mt-3 rounded-xl bg-amber-50 text-amber-700 text-sm px-3 py-2 ring-1 ring-amber-100">Tenés varias solicitudes abiertas. Vamos a resolverlas antes de tomar nuevas.</div>
    @endif

    <div class="mt-2 rounded-xl bg-marca-50 text-marca-800 text-xs px-3 py-2 ring-1 ring-marca-100">
        Reclamos por error en el pedido hasta <strong>{{ $plazoError }} días</strong> de la factura · fallas con garantía hasta <strong>{{ $plazoGarantia }} días</strong>. Ante una falla repuesta verificada, se repone el producto o se emite nota de crédito.
    </div>

    @error('form') <div class="mt-3 rounded-xl bg-red-50 text-red-600 text-sm px-3 py-2">{{ $message }}</div> @enderror

    {{-- ===== Formulario de solicitud ===== --}}
    @if ($form)
        <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-5">

            {{-- Paso 1: elegir factura --}}
            @if (! $factura)
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-tinta">1 · Elegí la factura</h2>
                    <button wire:click="cancelar" class="text-sm text-gray-400 hover:text-gray-600">Cancelar</button>
                </div>
                @forelse ($facturas as $f)
                    <button wire:click="elegir({{ $f->id }})" wire:key="fac-{{ $f->id }}"
                            class="w-full text-left rounded-xl ring-1 ring-gray-100 hover:ring-marca-300 hover:bg-marca-50/40 px-4 py-3 mb-2 transition">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold text-tinta text-sm">{{ $f->t_comp }} {{ $f->n_comp }}</p>
                                <p class="text-xs text-gray-400">{{ ucfirst($f->empresa) }} · {{ $f->fecha_emis?->format('d/m/Y') }}</p>
                            </div>
                            <span class="text-sm font-bold text-tinta">$ {{ number_format($f->importe, 2, ',', '.') }}</span>
                        </div>
                    </button>
                @empty
                    <p class="text-center text-gray-400 py-8 text-sm">No encontramos facturas recientes para devolver. Si creés que es un error, hablá con tu vendedor.</p>
                @endforelse

            {{-- Paso 2: marcar artículos --}}
            @else
                <div class="flex items-center justify-between mb-1">
                    <h2 class="font-bold text-tinta">2 · ¿Qué querés devolver?</h2>
                    <button wire:click="volverAFacturas" class="text-sm text-marca-600 hover:underline">‹ Otra factura</button>
                </div>
                <p class="text-xs text-gray-400 mb-3">{{ $factura->t_comp }} {{ $factura->n_comp }} · {{ ucfirst($factura->empresa) }} · {{ $factura->fecha_emis?->format('d/m/Y') }}</p>

                <div class="space-y-2">
                    @foreach ($renglones as $r)
                        @php $cod = $r['cod']; @endphp
                        <div wire:key="reng-{{ $cod }}" class="rounded-xl ring-1 ring-gray-100 p-3">
                            @if (! $r['retornable'])
                                <p class="text-sm text-tinta">{{ $r['desc'] }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">Este producto no admite devolución.</p>
                            @elseif ($r['reclamable'] <= 0)
                                <p class="text-sm text-tinta">{{ $r['desc'] }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">Ya reclamaste todo lo facturado de este artículo.</p>
                            @else
                                <label class="flex items-start gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model.live="sel.{{ $cod }}.on" class="mt-1 h-4 w-4 rounded border-gray-300 text-lima-600 focus:ring-lima-500">
                                    <span class="flex-1">
                                        <span class="block text-sm font-medium text-tinta leading-tight">{{ $r['desc'] }}</span>
                                        <span class="block text-[11px] text-gray-400">Cód. {{ $cod }} · facturado: {{ rtrim(rtrim(number_format($r['cantidad'], 2, ',', '.'), '0'), ',') }} · podés devolver hasta {{ rtrim(rtrim(number_format($r['reclamable'], 2, ',', '.'), '0'), ',') }}</span>
                                    </span>
                                </label>

                                @if (data_get($sel, "$cod.on"))
                                    <div class="mt-3 pl-6 grid gap-2 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Cantidad</label>
                                            <input type="number" min="1" max="{{ $r['reclamable'] }}" step="1" wire:model="sel.{{ $cod }}.cant"
                                                   class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                                            @error("sel.$cod.cant") <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Motivo</label>
                                            <select wire:model="sel.{{ $cod }}.cat" class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400">
                                                @foreach ($motivos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                            </select>
                                            @error("sel.$cod.cat") <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] font-semibold text-gray-500 mb-1">¿Qué pasó?</label>
                                            <textarea wire:model="sel.{{ $cod }}.texto" rows="2" placeholder="Contanos brevemente" class="w-full rounded-lg border-2 border-gray-200 px-3 py-2 text-sm outline-none focus:border-marca-400 resize-none"></textarea>
                                            @error("sel.$cod.texto") <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] font-semibold text-gray-500 mb-1">¿Qué preferís?</label>
                                            <div class="flex gap-3">
                                                @foreach ($resoluciones as $k => $v)
                                                    <label class="flex items-center gap-1.5 text-sm text-tinta cursor-pointer">
                                                        <input type="radio" value="{{ $k }}" wire:model="sel.{{ $cod }}.resol" class="text-lima-600 focus:ring-lima-500">{{ $v }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Evidencia --}}
                <div class="mt-4">
                    <label class="block text-sm font-semibold text-tinta mb-1">Fotos del producto <span class="font-normal text-gray-400">(obligatorias si es falla o daño)</span></label>
                    <input type="file" multiple accept="image/*" wire:model="fotos" class="block w-full text-sm text-gray-500 file:mr-3 file:rounded-lg file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 file:font-semibold">
                    <div wire:loading wire:target="fotos" class="text-xs text-gray-400 mt-1">Subiendo…</div>
                    @if (count($fotos)) <p class="text-xs text-gray-500 mt-1">{{ count($fotos) }} foto(s) adjunta(s).</p> @endif
                    @error('fotos') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    @error('fotos.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="mt-5 flex items-center gap-2">
                    <button wire:click="solicitar" wire:loading.attr="disabled" wire:target="solicitar"
                            class="rounded-xl bg-lima-500 hover:bg-lima-600 text-white font-bold px-5 py-2.5 text-sm transition disabled:opacity-60">Enviar solicitud</button>
                    <button wire:click="cancelar" class="text-sm text-gray-400 hover:text-gray-600">Cancelar</button>
                </div>
            @endif
        </div>
    @endif

    {{-- ===== Mis solicitudes ===== --}}
    <div class="mt-6 space-y-2">
        @forelse ($rmas as $r)
            <div wire:key="rma-{{ $r->id }}" class="rounded-2xl bg-white ring-1 ring-gray-100 p-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-bold text-tinta">{{ $r->numero }}
                            @if ($r->n_comp)<span class="font-normal text-gray-400 text-sm">· {{ $r->t_comp }} {{ $r->n_comp }}</span>@endif
                        </p>
                        <ul class="mt-1 space-y-0.5">
                            @forelse ($r->lineas as $l)
                                <li class="text-sm text-gray-700">{{ rtrim(rtrim(number_format($l->cantidad, 2, ',', '.'), '0'), ',') }}× {{ $l->descripcion }}
                                    <span class="text-xs text-gray-400">— {{ $l->motivoLabel() }} · pide {{ $l->resolucionPrefLabel() }}</span></li>
                            @empty
                                <li class="text-sm text-gray-700">{{ $r->articulo }}</li>
                            @endforelse
                        </ul>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $ec[$r->estado] ?? '' }}">{{ $r->estadoLabel() }}</span>
                </div>
                @if ($r->fotosUrls())
                    <div class="mt-2 flex gap-1.5">
                        @foreach ($r->fotosUrls() as $u)<a href="{{ $u }}" target="_blank"><img src="{{ $u }}" class="h-12 w-12 rounded-lg object-cover ring-1 ring-gray-100"></a>@endforeach
                    </div>
                @endif
                @if ($r->nota)
                    <p class="mt-2 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600"><strong>Respuesta:</strong> {{ $r->nota }}</p>
                @endif
                @if ($r->estado === 'solicitada')
                    <div class="mt-2">
                        <button wire:click="cancelarSolicitud({{ $r->id }})" wire:confirm="¿Cancelar esta solicitud de devolución?"
                            class="text-xs font-semibold text-red-600 hover:underline">Cancelar solicitud</button>
                    </div>
                @endif
            </div>
        @empty
            <p class="text-center text-gray-400 py-12">No tenés solicitudes.</p>
        @endforelse
    </div>

    <div x-data="{ show: false }" x-on:rma-enviado.window="show = true; setTimeout(() => show = false, 2600)" x-show="show" x-cloak x-transition
        class="fixed bottom-5 left-1/2 -translate-x-1/2 z-50 rounded-full bg-tinta text-white px-5 py-3 shadow-xl text-sm font-semibold">
        Solicitud enviada ✓ — la revisamos y te respondemos
    </div>
</div>

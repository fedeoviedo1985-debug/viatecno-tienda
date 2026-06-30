<div class="mx-auto max-w-5xl px-4 py-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('gestion.pedido.editar', $pedido) }}" wire:navigate class="text-sm text-marca-600 hover:underline">← Volver a editar</a>
            <h1 class="font-display text-2xl font-bold text-tinta">Vista previa · subir {{ $pedido->numero }} a Tango</h1>
            <p class="text-sm text-gray-500">
                {{ \Illuminate\Support\Str::title($pedido->razon_social) }} (N° {{ $pedido->cod_client }}) ·
                vendedor {{ $codVended ?: '—' }} ·
                @if ($destino === 'split') <span class="text-amber-700 font-semibold">se parte en 2 pedidos</span>
                @elseif ($destino === 'tecnocel') sin factura (Tecnocel)
                @else con factura (Marcas) @endif
            </p>
        </div>
    </div>

    {{-- Aviso: es solo vista previa --}}
    <div class="mt-5 rounded-2xl bg-amber-50 ring-1 ring-amber-200 p-4 text-sm text-amber-900">
        <p class="font-bold">Esto es una vista previa — al pulsar “Subir a Tango” recién ahí se escribe.</p>
        <p class="mt-1">Es el SQL exacto que se insertaría. El vendedor, el transporte y el <strong>talonario</strong> se leen
        EN VIVO de Tango (GVA14) —los mismos datos que usa la escritura real—. El <strong>número de pedido</strong> lo asigna
        Tango al subir (MAX entre GVA21 y GVA55, +1, por base).</p>
    </div>

    {{-- Aviso: no se pudo leer GVA14 en vivo -> contexto provisional --}}
    @if ($hayProvisional)
        <div class="mt-3 rounded-2xl bg-red-50 ring-1 ring-red-200 p-4 text-sm text-red-800">
            <p class="font-bold">⚠️ No se pudo leer el cliente en Tango (GVA14) en vivo.</p>
            <p class="mt-1">El vendedor y el <strong>talonario</strong> que ves abajo son <strong>provisionales</strong>
            (se asume Responsable Inscripto → talonario 1) y pueden no coincidir con la realidad. La escritura real vuelve a
            leer GVA14 al subir, así que no se escribirá un pedido con datos provisionales: si Tango sigue sin responder, la
            subida fallará en vez de adivinar.</p>
        </div>
    @endif

    @forelse ($bloques as $b)
        <div class="mt-4 rounded-2xl bg-white ring-1 ring-gray-100 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display text-lg font-bold text-tinta">
                    {{ $b['etiqueta'] }}
                    @unless ($b['vivo'])
                        <span class="ml-2 align-middle rounded-md bg-red-100 text-red-700 text-[11px] font-semibold px-1.5 py-0.5">provisional</span>
                    @endunless
                </h2>
                <span class="text-sm text-gray-500">
                    base <span class="font-mono">{{ $b['db'] }}</span> ·
                    {{ $b['renglones'] }} renglón(es) · total ${{ number_format($b['total'], 0, ',', '.') }}
                </span>
            </div>

            <p class="mt-1 text-xs text-gray-500">
                vendedor <span class="font-mono">{{ $b['cod_vended'] }}</span> ·
                transporte <span class="font-mono">{{ $b['cod_transp'] }}</span> ·
                talonario <span class="font-mono font-semibold text-tinta">{{ $b['talonario'] }}</span>
                @if ($b['vivo']) <span class="text-lima-700">(GVA14 en vivo)</span> @endif
            </p>

            @if (! empty($b['advertencias']))
                <ul class="mt-2 list-disc list-inside text-xs text-amber-800">
                    @foreach ($b['advertencias'] as $a) <li>{{ $a }}</li> @endforeach
                </ul>
            @endif

            <details class="mt-3 group">
                <summary class="cursor-pointer text-sm font-semibold text-marca-700 hover:underline">Ver SQL exacto</summary>
                <pre class="mt-2 overflow-x-auto rounded-xl bg-tinta text-gray-100 text-xs leading-relaxed p-3">{{ $b['sql'] }}</pre>
            </details>
        </div>
    @empty
        <p class="mt-6 rounded-2xl bg-white ring-1 ring-gray-100 p-6 text-center text-gray-500">
            Este pedido no tiene renglones para subir.
        </p>
    @endforelse

    @if ($resultado)
        <div class="mt-5 rounded-2xl p-4 text-sm font-semibold ring-1 {{ $resultado['ok'] ? 'bg-lima-50 text-lima-800 ring-lima-200' : 'bg-red-50 text-red-700 ring-red-200' }}">
            {{ $resultado['ok'] ? '✓' : '⚠️' }} {{ $resultado['mensaje'] }}
            @if (! empty($resultado['numeros']))
                <span class="block mt-1 font-normal text-tinta">
                    @foreach ($resultado['numeros'] as $base => $nro)
                        {{ strtoupper($base) }}: pedido <span class="font-mono">{{ $nro }}</span>@if (! $loop->last) · @endif
                    @endforeach
                </span>
            @endif
        </div>
    @endif

    @if (! empty($bloques))
        <div class="mt-6 flex flex-wrap items-center gap-3">
            @if ($subido)
                <span class="rounded-xl bg-lima-100 text-lima-800 font-bold px-6 py-2.5 text-sm">✓ Ya subido a Tango</span>
            @elseif ($escrituraHabilitada)
                <button type="button" wire:click="subir" wire:loading.attr="disabled" wire:target="subir"
                        wire:confirm="¿Subir este pedido a Tango? Esto inserta el/los pedido(s) en el sistema (no factura)."
                        class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-6 py-2.5 text-sm transition">
                    <span wire:loading.remove wire:target="subir">Subir a Tango</span>
                    <span wire:loading wire:target="subir">Subiendo…</span>
                </button>
                <span class="text-xs text-gray-400">Inserta el pedido como PEDIDO (no factura). El número lo asigna Tango.</span>
            @elseif ($solicitado)
                <span class="rounded-xl bg-amber-100 text-amber-800 font-bold px-6 py-2.5 text-sm">⏳ Solicitado — lo sube el agente</span>
                <span class="text-xs text-gray-400">Marcado para subir; el agente LAN lo escribe en Tango en el próximo ciclo.</span>
            @else
                <button type="button" wire:click="solicitar" wire:loading.attr="disabled" wire:target="solicitar"
                        wire:confirm="¿Marcar este pedido para subir a Tango? Lo sube el agente LAN en el próximo ciclo."
                        class="rounded-xl bg-lima-500 hover:bg-lima-600 disabled:opacity-50 text-white font-bold px-6 py-2.5 text-sm transition">
                    <span wire:loading.remove wire:target="solicitar">Solicitar subida a Tango</span>
                    <span wire:loading wire:target="solicitar">Marcando…</span>
                </button>
                <span class="text-xs text-gray-400">Esta web no escribe a Tango directo: lo sube el agente LAN. El número lo asigna Tango.</span>
            @endif
        </div>
    @endif
</div>

@extends('layouts.app')

@php
    use Illuminate\Support\Str;

    $nombre  = $rep->nombreComercial();
    $specs   = trim((string) $rep->descripcion_tecnica);
    $foto    = $rep->fotoUrl() ?? optional($vars->first(fn ($v) => $v->fotoUrl()))->fotoUrl();
    $precio  = $rep->precioVigentePesos();

    // El campo `marca` de Tango trae basura como "otras" o "-" en la mayoria de los
    // articulos: eso NO puede salir publicado como marca real (ni en pantalla ni en los
    // datos estructurados). Ver docs/correcciones-catalogo-tango.md.
    $marca   = in_array(mb_strtolower(trim((string) $rep->marca)), ['', '-', 'otras', 'otra', 'sin marca', 'varios'], true)
        ? null
        : trim((string) $rep->marca);
    $waLink  = \App\Support\Ajustes::get('empresa_whatsapp_link', '5492235300130');
    $waTexto = rawurlencode('Hola! Vi en la web "' . $nombre . '" (cod. ' . $rep->codigo . ')'
        . ($hayStock ? '. Quería consultar por este artículo.' : ' y figura sin stock. ¿Lo consiguen?'));

    // La meta descripción sale de la ficha técnica cuando existe: es texto real del
    // producto, no relleno. Si no hay ficha, se arma con lo que sí sabemos.
    $resumen = $specs !== ''
        ? Str::limit(trim(preg_replace('/\s+/', ' ', str_replace('•', '', $specs))), 155)
        : Str::limit($nombre . ($marca ? ' — ' . $marca : '') . '. Disponible en Via Tecno, Mar del Plata. Envíos a todo el país.', 155);
    // Datos estructurados: es lo que le dice a Google el precio y si hay stock.
    $jsonLd = json_encode(array_filter([
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => $nombre,
        'sku'         => $rep->codigo,
        'description' => $resumen,
        'image'       => $foto ? [$foto] : null,
        'brand'       => $marca ? ['@type' => 'Brand', 'name' => $marca] : null,
        'offers'      => [
            '@type'         => 'Offer',
            'url'           => $rep->urlPublica(),
            'price'         => $precio,
            'priceCurrency' => 'ARS',
            'availability'  => $hayStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller'        => ['@type' => 'Organization', 'name' => 'Via Tecno'],
        ],
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp

@section('title', $nombre . ' — Via Tecno')
@section('description', $resumen)

@push('head')
    <link rel="canonical" href="{{ $rep->urlPublica() }}">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $nombre }}">
    <meta property="og:description" content="{{ $resumen }}">
    <meta property="og:url" content="{{ $rep->urlPublica() }}">
    @if ($foto)<meta property="og:image" content="{{ $foto }}">@endif
    <meta name="twitter:card" content="{{ $foto ? 'summary_large_image' : 'summary' }}">
    <script type="application/ld+json">{!! $jsonLd !!}</script>
@endpush

@section('content')
<div class="mx-auto max-w-5xl px-4 py-6">

    <nav class="text-xs text-gray-500 mb-4" aria-label="Migas">
        <a href="{{ route('home') }}" class="hover:text-marca-600">Inicio</a>
        <span class="mx-1">/</span>
        <a href="{{ route('productos', ['categoria' => $rep->categoria]) }}" class="hover:text-marca-600">
            {{ \App\Support\Categoria::label($rep->categoria) }}
        </a>
        <span class="mx-1">/</span>
        <span class="text-gray-700">{{ $nombre }}</span>
    </nav>

    <div class="grid md:grid-cols-2 gap-8">

        {{-- Foto --}}
        <div class="rounded-2xl bg-gradient-to-br from-gray-50 to-gray-100 aspect-square grid place-items-center overflow-hidden ring-1 ring-gray-100">
            @if ($foto)
                <img src="{{ $foto }}" alt="{{ $nombre }}" class="h-full w-full object-contain p-4">
            @else
                <span class="text-7xl">{{ $rep->categoriaIcono() }}</span>
            @endif
        </div>

        {{-- Datos --}}
        <div>
            <h1 class="text-2xl font-extrabold text-tinta leading-tight">{{ $nombre }}</h1>

            <p class="mt-1 text-xs text-gray-400">
                Código {{ $rep->codigo }}@if ($marca) · {{ $marca }}@endif
            </p>

            <div class="mt-3">
                @if ($hayStock)
                    <span class="inline-flex items-center gap-1 rounded-full bg-lima-50 text-lima-700 text-xs font-bold px-2.5 py-1">
                        <span class="h-1.5 w-1.5 rounded-full bg-lima-500"></span> Disponible
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold px-2.5 py-1">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Sin stock — consultanos
                    </span>
                @endif
            </div>

            <p class="mt-4 text-3xl font-extrabold text-marca-700">${{ number_format($precio, 0, ',', '.') }}</p>
            <p class="text-[11px] text-gray-400">Precio sin imp. nac.: ${{ number_format($rep->precioSinImpuestos(), 0, ',', '.') }}</p>

            @if ($vars->count() > 1)
                <div class="mt-4">
                    <p class="text-xs font-semibold text-gray-500 mb-1.5">Colores</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($vars as $v)
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs
                                         {{ $v->hayStock() ? 'border-gray-200 text-gray-700' : 'border-gray-100 text-gray-400 line-through' }}">
                                <span class="h-3.5 w-3.5 rounded-full border border-black/10" style="background:{{ $v->swatchCss() }}"></span>
                                {{ $v->colorLabel() }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-6 space-y-2">
                @if ($hayStock)
                    <livewire:comprar-producto :codigo="$rep->codigo" :grupo="(string) $rep->grupo" />
                @endif
                <a href="https://wa.me/{{ $waLink }}?text={{ $waTexto }}" target="_blank" rel="noopener"
                   class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#25D366] hover:bg-[#1da851] text-white font-bold py-3 text-sm transition">
                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.5 14.4c-.3-.2-1.7-.9-2-1-.3-.1-.5-.2-.7.1-.2.3-.7 1-.9 1.2-.2.2-.3.2-.6.1-.3-.2-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.5-.5c.1-.2.2-.3.3-.5 0-.2 0-.4-.1-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.4.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.7-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>
                    {{ $hayStock ? 'Consultar por WhatsApp' : 'Preguntar si lo consiguen' }}
                </a>
            </div>

            @if ($specs !== '')
                <div class="mt-7">
                    <h2 class="text-sm font-bold text-tinta mb-2">Ficha técnica</h2>
                    <p class="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{{ $specs }}</p>
                </div>
            @endif
        </div>
    </div>

    @if ($relacionados->isNotEmpty())
        <div class="mt-12">
            <h2 class="text-sm font-bold text-tinta mb-3">También te puede servir</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach ($relacionados as $r)
                    <a href="{{ $r->urlPublica() }}" class="rounded-xl ring-1 ring-gray-100 hover:ring-marca-200 p-3 transition">
                        <div class="aspect-square grid place-items-center bg-gray-50 rounded-lg overflow-hidden mb-2">
                            @if ($r->fotoUrl())
                                <img src="{{ $r->fotoUrl() }}" alt="{{ $r->nombreComercial() }}" loading="lazy" class="h-full w-full object-contain p-1">
                            @else
                                <span class="text-3xl">{{ $r->categoriaIcono() }}</span>
                            @endif
                        </div>
                        <p class="text-xs font-semibold text-tinta line-clamp-2 leading-snug">{{ $r->nombreComercial() }}</p>
                        <p class="text-xs font-bold text-marca-700 mt-1">${{ number_format($r->precioVigentePesos(), 0, ',', '.') }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

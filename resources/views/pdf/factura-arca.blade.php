@php
    $m = fn ($n) => '$ ' . number_format((float) $n, 2, ',', '.');
    $prueba = $f->entorno !== 'produccion';
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $f->tipoLabel() }} {{ $f->numeroFormateado() }}</title>
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 10px; color: #111; margin: 0; }
    .caja { border: 1px solid #111; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 4px 6px; vertical-align: top; }
    .cab td { width: 50%; }
    .letra { width: 54px; text-align: center; border: 1px solid #111; font-size: 28px; font-weight: bold; line-height: 1; padding: 4px 0; }
    .letra small { display: block; font-size: 8px; font-weight: normal; }
    .original { text-align: center; font-weight: bold; border: 1px solid #111; border-bottom: 0; padding: 3px; }
    h1 { font-size: 15px; margin: 0 0 4px; }
    .items th { background: #eee; border-bottom: 1px solid #111; text-align: left; }
    .items td { border-bottom: 1px solid #ddd; }
    .num { text-align: right; white-space: nowrap; }
    .totales td { padding: 3px 6px; }
    .total { font-size: 13px; font-weight: bold; }
    .transp { margin-top: 6px; font-size: 9px; border: 1px solid #999; padding: 4px 6px; }
    .pie td { vertical-align: middle; }
    .prueba { color: #b00; font-weight: bold; text-align: center; font-size: 12px; border: 2px solid #b00; padding: 4px; margin-bottom: 6px; }
</style>
</head>
<body>
@if ($prueba)
    <div class="prueba">COMPROBANTE DE PRUEBA (HOMOLOGACIÓN ARCA) — SIN VALIDEZ FISCAL</div>
@endif

<div class="original">ORIGINAL</div>
<table class="caja cab">
    <tr>
        <td>
            <h1>{{ $emisor['razon_social'] }}</h1>
            <div><b>Domicilio comercial:</b> {{ $emisor['domicilio'] }}</div>
            <div><b>Condición frente al IVA:</b> {{ $emisor['condicion'] }}</div>
        </td>
        <td style="width:60px; padding-top:8px;">
            <div class="letra">{{ $f->letra() }}<small>COD. {{ str_pad($f->tipo_cbte, 3, '0', STR_PAD_LEFT) }}</small></div>
        </td>
        <td>
            <h1>{{ mb_strtoupper(\Illuminate\Support\Str::beforeLast($f->tipoLabel(), ' ')) }}</h1>
            <div><b>Punto de venta:</b> {{ sprintf('%05d', $f->pto_vta) }} &nbsp; <b>Comp. nro:</b> {{ sprintf('%08d', $f->numero) }}</div>
            <div><b>Fecha de emisión:</b> {{ $f->fecha->format('d/m/Y') }}</div>
            <div><b>CUIT:</b> {{ $emisor['cuit'] }}</div>
            @if ($emisor['iibb'])<div><b>Ingresos Brutos:</b> {{ $emisor['iibb'] }}</div>@endif
            @if ($emisor['inicio'])<div><b>Inicio de actividades:</b> {{ $emisor['inicio'] }}</div>@endif
        </td>
    </tr>
</table>

<table class="caja" style="margin-top:6px;">
    <tr>
        <td><b>Cliente:</b> {{ $p->razon_social ?: 'Consumidor Final' }}@if ((int) $f->doc_tipo === 96) &nbsp; <b>DNI:</b> {{ $f->doc_nro }}@endif</td>
        <td><b>Condición frente al IVA:</b> Consumidor Final</td>
    </tr>
    <tr>
        <td><b>Domicilio:</b> {{ $p->envio_direccion ?: '-' }}</td>
        <td><b>Condición de venta:</b> Contado — {{ $p->metodoPagoLabel() }} &nbsp; <b>Pedido:</b> {{ $p->numero }}</td>
    </tr>
</table>

<table class="items" style="margin-top:6px;">
    <thead>
        <tr><th>Código</th><th>Descripción</th><th class="num">Cant.</th><th class="num">Precio unit.</th><th class="num">Subtotal</th></tr>
    </thead>
    <tbody>
        @foreach ($p->lineas as $l)
            <tr>
                <td>{{ $l->codigo }}</td>
                <td>{{ $l->descripcion }}@if ($l->color) — {{ $l->color }}@endif</td>
                <td class="num">{{ $l->cantidad }}</td>
                <td class="num">{{ $m($l->precio_pesos) }}</td>
                <td class="num">{{ $m($l->subtotal) }}</td>
            </tr>
        @endforeach
        @if ((int) $p->descuento > 0)
            <tr><td></td><td>Descuento{{ $p->cupon_codigo ? ' (cupón ' . $p->cupon_codigo . ')' : '' }}</td><td class="num">1</td><td class="num">-{{ $m($p->descuento) }}</td><td class="num">-{{ $m($p->descuento) }}</td></tr>
        @endif
        @if ((int) $p->envio_costo > 0)
            <tr><td></td><td>Envío</td><td class="num">1</td><td class="num">{{ $m($p->envio_costo) }}</td><td class="num">{{ $m($p->envio_costo) }}</td></tr>
        @endif
    </tbody>
</table>

<table class="totales" style="margin-top:6px;">
    <tr><td></td><td class="num total" style="width:40%;">Importe total: {{ $m($f->imp_total) }}</td></tr>
</table>

{{-- Ley 27.743 — Régimen de Transparencia Fiscal al Consumidor --}}
<div class="transp">
    <b>Régimen de Transparencia Fiscal al Consumidor (Ley 27.743)</b><br>
    IVA contenido: {{ $m($f->imp_iva) }} &nbsp;·&nbsp; Otros impuestos nacionales indirectos: {{ $m(0) }}
</div>

<table class="pie" style="margin-top:10px;">
    <tr>
        <td style="width:110px;"><img src="{{ $qr }}" style="width:100px; height:100px;"></td>
        <td>
            <div style="font-size:11px;"><b>Comprobante autorizado por ARCA</b></div>
            <div><b>CAE:</b> {{ $f->cae }}</div>
            <div><b>Vencimiento del CAE:</b> {{ $f->cae_vto->format('d/m/Y') }}</div>
        </td>
    </tr>
</table>
</body>
</html>

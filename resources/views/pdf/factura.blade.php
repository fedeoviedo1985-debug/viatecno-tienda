@php
    use App\Support\Ajustes;
    $fmt = fn ($n) => '$' . number_format((float) $n, 2, ',', '.');
    $titulo = ['FAC' => 'FACTURA', 'N/C' => 'NOTA DE CRÉDITO', 'N/D' => 'NOTA DE DÉBITO'][$venta->t_comp] ?? 'COMPROBANTE';
    $letra = strtoupper(substr($venta->n_comp, 0, 1));
    if (! in_array($letra, ['A', 'B', 'C', 'E', 'M'], true)) { $letra = 'B'; }
    $neto = (float) $venta->importe_neto;
    $iva = (float) $venta->importe_iva;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #14132b; font-size: 11px; margin: 0; }
        .wrap { padding: 16px 22px; }
        table { border-collapse: collapse; }
        .head { width: 100%; }
        .head td { vertical-align: top; width: 50%; }
        .letra { width: 56px; height: 50px; border: 2px solid #14132b; text-align: center; }
        .letra .l { font-size: 30px; font-weight: bold; line-height: 1; }
        .letra .c { font-size: 8px; }
        .emisor h1 { font-size: 16px; margin: 0 0 4px; }
        .small { font-size: 10px; color: #333; }
        .doc { text-align: right; }
        .doc .t { font-size: 16px; font-weight: bold; }
        .center { text-align: center; }
        .sep { border-top: 1px solid #999; margin: 8px 0; }
        .cli { font-size: 10px; }
        table.items { width: 100%; margin-top: 8px; }
        table.items th { background: #f0f0f4; text-align: left; padding: 5px 6px; font-size: 9px; text-transform: uppercase; border-bottom: 1px solid #aaa; }
        table.items td { padding: 4px 6px; border-bottom: 1px solid #eee; }
        .num { text-align: right; }
        .tot { width: 260px; float: right; margin-top: 8px; }
        .tot td { padding: 3px 6px; font-size: 11px; }
        .tot .big td { font-size: 14px; font-weight: bold; border-top: 2px solid #14132b; }
        .cae { clear: both; padding-top: 14px; font-size: 11px; }
        .cae strong { font-size: 13px; }
        .pie { margin-top: 14px; padding-top: 8px; border-top: 1px solid #ddd; font-size: 9px; color: #888; }
    </style>
</head>
<body>
<div class="wrap">
    <table class="head">
        <tr>
            <td class="emisor">
                <h1>Marcas Tecnología S.R.L</h1>
                <div class="small">
                    {{ Ajustes::get('empresa_direccion', 'Dorrego 2043, Mar del Plata') }}<br>
                    CUIT: 30-70867995-6 · IVA Responsable Inscripto<br>
                    Ingresos Brutos: 30-70867995-6 · Inicio de actividades: 05/03/2004
                </div>
            </td>
            <td class="doc">
                <table style="margin-left:auto;"><tr>
                    <td class="letra"><div class="l">{{ $letra }}</div><div class="c">COD. {{ $letra === 'A' ? '01' : '06' }}</div></td>
                </tr></table>
                <div class="t">{{ $titulo }}</div>
                <div class="small">
                    Pto. Venta: {{ str_pad($venta->pto_vta ?? '', 5, '0', STR_PAD_LEFT) }} · Comp. Nº: {{ $venta->n_comp }}<br>
                    Fecha: {{ $venta->fecha_emis?->format('d/m/Y') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="sep"></div>

    <div class="cli">
        <strong>{{ $cliente ? \Illuminate\Support\Str::title($cliente->razon_social) : 'Consumidor' }}</strong>
        @if ($cliente?->cuit) · CUIT: {{ $cliente->cuit }}@endif<br>
        Cód. {{ $venta->cod_client }}@if ($cliente?->localidad) · {{ $cliente->localidad }}@endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width:55px;">Cant.</th>
                <th>Descripción</th>
                <th class="num" style="width:85px;">P. unit.</th>
                <th class="num" style="width:90px;">Importe</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lineas as $l)
                <tr>
                    <td>{{ rtrim(rtrim(number_format((float) $l->cantidad, 2, ',', '.'), '0'), ',') }}</td>
                    <td>{{ $l->descripcion ?: $l->cod_articu }}</td>
                    <td class="num">{{ $fmt($l->precio) }}</td>
                    <td class="num">{{ $fmt($l->importe) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center" style="color:#999;padding:12px;">Sin renglones registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="tot">
        <tr><td>Neto gravado</td><td class="num">{{ $fmt($neto) }}</td></tr>
        <tr><td>IVA 21%</td><td class="num">{{ $fmt($iva) }}</td></tr>
        <tr class="big"><td>TOTAL</td><td class="num">{{ $fmt($venta->importe) }}</td></tr>
    </table>

    <div class="cae">
        <strong>CAE Nº:</strong> {{ $venta->cae ?: '—' }}
        @if ($venta->cae_vto) &nbsp;·&nbsp; <strong>Vto. CAE:</strong> {{ $venta->cae_vto->format('d/m/Y') }} @endif
    </div>

    <div class="pie">
        DUPLICADO — Reimpresión generada desde el sistema a partir de los datos del comprobante.
        El comprobante original fue autorizado por AFIP con el CAE indicado.
    </div>
</div>
</body>
</html>

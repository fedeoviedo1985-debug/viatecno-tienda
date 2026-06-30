@php
    use App\Support\Ajustes;
    $fmt = fn ($n) => '$' . number_format((float) $n, 2, ',', '.');
    $totalLineas = $lineas->sum(fn ($l) => (float) $l->importe);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #14132b; font-size: 12px; margin: 0; }
        .barra { background: #2505A2; color: #fff; padding: 14px 20px; }
        .barra h1 { margin: 0; font-size: 20px; letter-spacing: .5px; }
        .barra p { margin: 2px 0 0; font-size: 11px; color: #cdb8ff; }
        .cont { padding: 18px 20px; }
        .doc { float: right; text-align: right; }
        .doc .tag { display: inline-block; border: 2px solid #14132b; border-radius: 6px; padding: 4px 12px; font-weight: bold; font-size: 14px; }
        .doc .nro { margin-top: 4px; font-size: 12px; }
        .clear { clear: both; }
        .cli { margin-top: 8px; padding: 10px 12px; background: #f4f3fb; border-radius: 6px; }
        .cli strong { font-size: 13px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.items th { background: #f0f0f4; text-align: left; padding: 6px 8px; font-size: 10px; text-transform: uppercase; color: #555; border-bottom: 2px solid #ddd; }
        table.items td { padding: 6px 8px; border-bottom: 1px solid #eee; font-size: 11px; }
        .num { text-align: right; }
        .tot { margin-top: 12px; text-align: right; }
        .tot .big { font-size: 16px; font-weight: bold; }
        .pie { margin-top: 22px; padding-top: 10px; border-top: 1px solid #ddd; font-size: 10px; color: #888; }
    </style>
</head>
<body>
    <div class="barra">
        <h1>{{ Ajustes::get('empresa_nombre', 'VIA TECNO') }}</h1>
        <p>{{ Ajustes::get('empresa_direccion', 'Dorrego 2043, Mar del Plata') }} · Tel {{ Ajustes::get('empresa_telefono', '0223 494-1379') }} · {{ Ajustes::get('empresa_email', 'noreply@viatecno.com.ar') }}</p>
    </div>

    <div class="cont">
        <div class="doc">
            <span class="tag">PRESUPUESTO</span>
            <div class="nro">N° {{ $venta->n_comp }}</div>
            <div class="nro">Fecha: {{ $venta->fecha_emis?->format('d/m/Y') }}</div>
        </div>
        <div style="font-size:11px;color:#888;">Comprobante no fiscal</div>
        <div class="clear"></div>

        <div class="cli">
            <strong>{{ $cliente ? \Illuminate\Support\Str::title($cliente->razon_social) : 'Cliente '.$venta->cod_client }}</strong><br>
            Cód. {{ $venta->cod_client }}@if ($cliente?->localidad) · {{ $cliente->localidad }}@endif
            @if ($cliente?->cuit) · CUIT {{ $cliente->cuit }}@endif
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width:60px;">Cant.</th>
                    <th>Descripción</th>
                    <th class="num" style="width:90px;">P. unit.</th>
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
                    <tr><td colspan="4" style="text-align:center;color:#999;padding:14px;">Sin renglones registrados.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="tot">
            <span class="big">TOTAL: {{ $fmt($venta->importe ?? $totalLineas) }}</span>
        </div>

        <div class="pie">
            Documento generado por {{ Ajustes::get('empresa_nombre', 'Tecnocel') }} a partir de los datos del comprobante.
            <strong>PRESUPUESTO — no válido como factura.</strong>
        </div>
    </div>
</body>
</html>

@php($f = $factura)
@php($p = $factura->pedido)
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="max-width:560px;margin:0 auto;padding:24px;">
        <div style="background:#fff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb;">
            <div style="background:#1d4ed8;color:#fff;padding:18px 22px;">
                <h1 style="margin:0;font-size:18px;">Tu factura de la compra {{ $p->numero }}</h1>
            </div>
            <div style="padding:22px;font-size:14px;line-height:1.5;">
                <p style="margin:0 0 12px;">¡Gracias por tu compra! Te adjuntamos la factura electrónica.</p>
                <table style="width:100%;border-collapse:collapse;">
                    <tr><td style="padding:6px 0;color:#6b7280;">Comprobante</td><td style="text-align:right;font-weight:bold;">{{ $f->tipoLabel() }} {{ $f->numeroFormateado() }}</td></tr>
                    <tr><td style="padding:6px 0;color:#6b7280;">Fecha</td><td style="text-align:right;">{{ $f->fecha->format('d/m/Y') }}</td></tr>
                    <tr><td style="padding:6px 0;color:#6b7280;">Total</td><td style="text-align:right;font-weight:bold;">${{ number_format((float) $f->imp_total, 2, ',', '.') }}</td></tr>
                </table>
                @if ($f->entorno !== 'produccion')
                    <p style="margin:14px 0 0;color:#b91c1c;font-weight:bold;">Comprobante de PRUEBA, sin validez fiscal.</p>
                @endif
            </div>
        </div>
        <p style="text-align:center;color:#9ca3af;font-size:11px;margin-top:14px;">Via Tecno · {{ \App\Support\Ajustes::get('empresa_razon_social', 'VIA MI FLOR NATAL SRL') }}</p>
    </div>
</body>
</html>

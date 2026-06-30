@php($p = $pedido)
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="max-width:560px;margin:0 auto;padding:24px;">
        <div style="background:#fff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb;">
            <div style="background:#1d4ed8;color:#fff;padding:18px 22px;">
                <h1 style="margin:0;font-size:18px;">🛒 Nuevo pedido {{ $p->numero }}</h1>
            </div>
            <div style="padding:22px;">
                <p style="margin:0 0 12px;font-size:15px;">
                    <strong>{{ \Illuminate\Support\Str::title($p->razon_social) }}</strong> (N° {{ $p->cod_client }})
                    @if ($p->localidad)<br><span style="color:#6b7280;">{{ \Illuminate\Support\Str::title($p->localidad) }}</span>@endif
                </p>
                <table style="width:100%;border-collapse:collapse;font-size:14px;margin-top:8px;">
                    <tr><td style="padding:6px 0;color:#6b7280;">Unidades</td><td style="text-align:right;font-weight:bold;">{{ $p->unidades }}</td></tr>
                    <tr><td style="padding:6px 0;color:#6b7280;">Total</td><td style="text-align:right;font-weight:bold;">${{ number_format((float) $p->total, 0, ',', '.') }}</td></tr>
                    <tr><td style="padding:6px 0;color:#6b7280;">Estado</td><td style="text-align:right;">{{ $p->estadoLabel() }}</td></tr>
                </table>
                <div style="margin-top:20px;text-align:center;">
                    <a href="{{ route('gestion.pedidos') }}" style="display:inline-block;background:#84cc16;color:#fff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:10px;">Ver el pedido en el panel</a>
                </div>
            </div>
        </div>
        <p style="text-align:center;color:#9ca3af;font-size:11px;margin-top:14px;">Tecnocel · aviso automático de pedido nuevo</p>
    </div>
</body>
</html>

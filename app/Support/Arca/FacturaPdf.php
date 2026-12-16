<?php

namespace App\Support\Arca;

use App\Models\Factura;
use App\Support\Ajustes;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** Representación impresa de la factura electrónica (PDF con el QR de ARCA, RG 4892/2020). */
class FacturaPdf
{
    public static function generar(Factura $factura): string
    {
        abort_unless($factura->emitida(), 404);
        $factura->loadMissing('pedido.lineas');

        return Pdf::loadView('pdf.factura-arca', [
            'f'       => $factura,
            'p'       => $factura->pedido,
            'emisor'  => self::emisor(),
            'qr'      => self::qr($factura),
        ])->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->output();
    }

    public static function nombreArchivo(Factura $f): string
    {
        return 'factura-' . $f->letra() . '-' . $f->numeroFormateado() . '.pdf';
    }

    /** Datos del emisor que exige el comprobante impreso. */
    public static function emisor(): array
    {
        return [
            'razon_social' => Ajustes::get('empresa_razon_social', 'VIA MI FLOR NATAL SRL'),
            'cuit'         => (string) config('arca.cuit'),
            // Vía config (no env()): con config:cache en producción env() devuelve null.
            'domicilio'    => config('arca.emisor.domicilio') ?: Ajustes::get('empresa_direccion', ''),
            'iibb'         => (string) config('arca.emisor.iibb'),
            'inicio'       => (string) config('arca.emisor.inicio'),
            'condicion'    => 'IVA Responsable Inscripto',
        ];
    }

    /** Imagen PNG (data URI) del QR obligatorio, con el JSON que define ARCA. */
    public static function qr(Factura $f): string
    {
        $datos = [
            'ver'        => 1,
            'fecha'      => $f->fecha->format('Y-m-d'),
            'cuit'       => (int) config('arca.cuit'),
            'ptoVta'     => $f->pto_vta,
            'tipoCmp'    => $f->tipo_cbte,
            'nroCmp'     => (int) $f->numero,
            'importe'    => (float) $f->imp_total,
            'moneda'     => 'PES',
            'ctz'        => 1,
            'tipoDocRec' => $f->doc_tipo,
            'nroDocRec'  => (int) $f->doc_nro,
            'tipoCodAut' => 'E',
            'codAut'     => (int) $f->cae,
        ];
        $url = 'https://www.afip.gob.ar/fe/qr/?p=' . base64_encode(json_encode($datos));

        return (new QRCode(new QROptions([
            'outputType'      => QROutputInterface::GDIMAGE_PNG,
            'outputBase64'    => true,
            'scale'           => 4,
        ])))->render($url);
    }
}

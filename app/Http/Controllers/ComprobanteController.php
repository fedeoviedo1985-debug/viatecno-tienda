<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Venta;
use App\Models\VentaLinea;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Descarga del comprobante de una venta de Tango.
//  - Tecnocel: remito/presupuesto RECONSTRUIDO (no fiscal) desde los renglones.
//  - Marcas: factura AFIP. Por ahora sirve el PDF original SI Tango lo archivó
//    (caché de descargas). La reconstrucción de todas las facturas está a definir.
// Aislamiento: el vendedor solo descarga comprobantes de SUS clientes.
class ComprobanteController extends Controller
{
    /** Descarga del STAFF: Dev/CEO cualquiera; vendedor solo de sus clientes. */
    public function descargar(Venta $venta): Response
    {
        $user = Auth::guard('staff')->user();
        if ($user && ! $user->veTodo()) {
            $esSuyo = $venta->cod_vended === $user->cod_vended
                || Cliente::where('cod_client', $venta->cod_client)->where('cod_vended', $user->cod_vended)->exists();
            abort_unless($esSuyo, 403);
        }

        return $this->servir($venta);
    }

    /** Descarga del CLIENTE: solo sus propios comprobantes (por nº de cliente). */
    public function cliente(Venta $venta): Response
    {
        abort_unless($venta->cod_client === Auth::user()?->cod_client, 403);

        return $this->servir($venta);
    }

    /** Entrega el comprobante: remito reconstruido (Tecnocel) o factura (Marcas). */
    private function servir(Venta $venta): Response
    {
        if ($venta->empresa === 'tecnocel') {
            return $this->remitoTecnocel($venta);
        }

        // Marcas: si Tango archivó el PDF original (AFIP), se sirve ese (es el exacto).
        if (is_file($venta->rutaPdfMarcas())) {
            return response()->file($venta->rutaPdfMarcas(), [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="factura-' . $venta->n_comp . '.pdf"',
            ]);
        }

        // Si no, se reconstruye un duplicado fiel desde los datos (CAE + renglones).
        return $this->facturaMarcas($venta);
    }

    /** Reconstruye la factura de Marcas (duplicado con CAE) desde los datos de Tango. */
    private function facturaMarcas(Venta $venta): Response
    {
        $cliente = Cliente::where('cod_client', $venta->cod_client)->first();
        $lineas = VentaLinea::where('empresa', 'marcas')
            ->where('t_comp', $venta->t_comp)
            ->where('n_comp', $venta->n_comp)
            ->get();

        $pdf = Pdf::loadView('pdf.factura', [
            'venta'   => $venta,
            'cliente' => $cliente,
            'lineas'  => $lineas,
        ])->setPaper('a4');

        $nombre = 'factura-' . str_replace(['/', ' '], '-', $venta->n_comp) . '.pdf';

        return $pdf->download($nombre);
    }

    /** Genera el remito/presupuesto reconstruido de Tecnocel (no fiscal). */
    private function remitoTecnocel(Venta $venta): Response
    {
        $cliente = Cliente::where('cod_client', $venta->cod_client)->first();
        $lineas = VentaLinea::where('empresa', 'tecnocel')
            ->where('t_comp', $venta->t_comp)
            ->where('n_comp', $venta->n_comp)
            ->get();

        $pdf = Pdf::loadView('pdf.remito', [
            'venta'   => $venta,
            'cliente' => $cliente,
            'lineas'  => $lineas,
        ])->setPaper('a4');

        $nombre = 'remito-' . str_replace(['/', ' '], '-', $venta->n_comp) . '.pdf';

        return $pdf->download($nombre);
    }
}

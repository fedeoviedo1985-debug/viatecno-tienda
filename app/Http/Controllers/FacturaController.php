<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Support\Arca\FacturaPdf;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// PDF de la factura electrónica ARCA de un pedido web.
class FacturaController extends Controller
{
    /** Cliente: solo las facturas de SUS pedidos. */
    public function cliente(Factura $factura): Response
    {
        abort_unless($factura->pedido?->cliente_id === Auth::id(), 403);

        return $this->servir($factura);
    }

    /** Staff (gestión): cualquier factura. */
    public function gestion(Factura $factura): Response
    {
        return $this->servir($factura);
    }

    private function servir(Factura $factura): Response
    {
        abort_unless($factura->emitida(), 404);

        return response(FacturaPdf::generar($factura), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . FacturaPdf::nombreArchivo($factura) . '"',
        ]);
    }
}

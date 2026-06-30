<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Support\ExportadorPedido;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PedidoExcelController extends Controller
{
    /** Descarga del cliente: solo su propio pedido. */
    public function cliente(Pedido $pedido): BinaryFileResponse
    {
        abort_unless($pedido->cliente_id === Auth::id(), 403);

        return $this->descargar($pedido);
    }

    /**
     * Descarga del staff. Dev y CEO: cualquier pedido. Vendedor: solo los de
     * SUS clientes (aislamiento de datos, Fase E).
     */
    public function staff(Pedido $pedido): BinaryFileResponse
    {
        $user = Auth::guard('staff')->user();
        if ($user && ! $user->veTodo()) {
            abort_unless(
                $pedido->cliente && $pedido->cliente->cod_vended === $user->cod_vended,
                403
            );
        }

        return $this->descargar($pedido);
    }

    /** Genera y entrega el .xlsx (layout GENERADOR), borrándolo tras el envío. */
    private function descargar(Pedido $pedido): BinaryFileResponse
    {
        $ruta = ExportadorPedido::xlsx($pedido->load('lineas'));

        return response()
            ->download($ruta, ExportadorPedido::nombreArchivo($pedido))
            ->deleteFileAfterSend();
    }
}

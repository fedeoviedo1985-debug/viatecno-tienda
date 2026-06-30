<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Rma;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

// Sirve archivos PRIVADOS (fotos de evidencia de devoluciones y de guías de envío)
// con chequeo de pertenencia. Antes vivían en /storage público con nombre
// enumerable (cualquiera con el link los bajaba). Ahora viven en disco privado y
// solo los ve el cliente dueño o el staff con alcance sobre ese cliente.
class ArchivoController extends Controller
{
    public function rmaFoto(Rma $rma, int $i)
    {
        $this->autorizar($rma->cliente_id, $rma->cod_vended);

        $rutas = $rma->fotos ?? [];
        abort_unless(isset($rutas[$i]) && Storage::disk('local')->exists($rutas[$i]), 404);

        return Storage::disk('local')->response($rutas[$i]);
    }

    public function guiaFoto(Pedido $pedido)
    {
        $codVended = Cliente::find($pedido->cliente_id)?->cod_vended;
        $this->autorizar($pedido->cliente_id, $codVended);

        abort_unless($pedido->guia_foto && Storage::disk('local')->exists($pedido->guia_foto), 404);

        return Storage::disk('local')->response($pedido->guia_foto);
    }

    public function pagoComprobante(Pedido $pedido)
    {
        $codVended = Cliente::find($pedido->cliente_id)?->cod_vended;
        $this->autorizar($pedido->cliente_id, $codVended);

        abort_unless($pedido->pago_comprobante && Storage::disk('local')->exists($pedido->pago_comprobante), 404);

        return Storage::disk('local')->response($pedido->pago_comprobante);
    }

    public function retencionComprobante(Pedido $pedido, int $i)
    {
        $codVended = Cliente::find($pedido->cliente_id)?->cod_vended;
        $this->autorizar($pedido->cliente_id, $codVended);

        $rutas = $pedido->retencion_comprobantes ?? [];
        abort_unless(isset($rutas[$i]) && Storage::disk('local')->exists($rutas[$i]), 404);

        return Storage::disk('local')->response($rutas[$i]);
    }

    /** Pasa si el cliente logueado es el dueño, o el staff ve a ese cliente. */
    private function autorizar(?int $clienteId, ?string $codVended): void
    {
        $cli = Auth::guard('web')->user();
        if ($cli && $clienteId && $cli->id === $clienteId) {
            return;
        }

        $staff = Auth::guard('staff')->user();
        abort_unless($staff && ($staff->veTodo() || $codVended === $staff->cod_vended), 403);
    }
}

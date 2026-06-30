<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Mitad B del puente (escritura pedidos → Tango). El AGENTE LAN:
 *   1) pollea `pendientes()` → pedidos que el staff marcó para subir,
 *   2) los escribe en Tango (en la LAN, con SubidorTango),
 *   3) reporta el nº por base con `marcarSubido()`.
 * La web NUNCA escribe a Tango; solo entrega datos y persiste el resultado.
 */
class AgentePedidosController extends Controller
{
    /** Pedidos solicitados y todavía sin candado, con todo lo que el agente necesita. */
    public function pendientes(): JsonResponse
    {
        $pedidos = Pedido::pendientesDeTango()
            ->with('lineas')
            ->orderBy('id')
            ->get()
            ->map->paraAgente()
            ->all();

        return response()->json(['pedidos' => $pedidos]);
    }

    /** El agente reporta el nº que Tango asignó a una base; la web lo persiste (+ candado). */
    public function marcarSubido(Request $request, Pedido $pedido): JsonResponse
    {
        $data = $request->validate([
            'base' => 'required|in:marcas,tecnocel',
            'nro'  => 'required|string|max:20',
        ]);

        $pedido->registrarNumeroTango($data['base'], $data['nro']);
        $pedido->refresh();

        return response()->json([
            'ok'      => true,
            'subido'  => $pedido->subidoATango(),
            'numeros' => [
                'marcas'   => $pedido->tango_nro_marcas,
                'tecnocel' => $pedido->tango_nro_tecnocel,
            ],
        ]);
    }
}

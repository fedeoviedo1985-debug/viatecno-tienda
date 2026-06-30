<?php

namespace App\Console\Commands;

use App\Models\Pedido;
use App\Models\PedidoLinea;
use App\Support\Tango\RegistroSubidas;
use App\Support\Tango\SubidorTango;
use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Mitad B del puente — corre en el AGENTE LAN (con acceso a Tango y TANGO_WRITE_ENABLED).
 * Levanta de la web los pedidos que el staff marcó para subir, los ESCRIBE en Tango
 * (SubidorTango) y le reporta a la web el nº por base. La web persiste el estado.
 *
 * Crash-safety: cada base se anota en el diario local ANTES de confirmarla a la web;
 * si el POST falla, queda y se re-reporta en la próxima corrida (y nunca se reinserta
 * en Tango, porque el diario la cuenta como ya escrita).
 */
class SubirPendientesTango extends Command
{
    protected $signature = 'tango:subir-pendientes';

    protected $description = 'Sube a Tango los pedidos que el staff marcó (corre en la LAN).';

    public function handle(SubidorTango $subidor, RegistroSubidas $diario): int
    {
        if (! SubidorTango::habilitado()) {
            $this->error('Escritura a Tango deshabilitada (TANGO_WRITE_ENABLED=false). Este comando corre en la LAN.');

            return self::FAILURE;
        }

        $web = rtrim((string) config('services.agente.web_url'), '/');
        $token = (string) config('services.agente.token');
        if ($web === '' || $token === '') {
            $this->error('Falta AGENTE_WEB_URL o AGENTE_LAN_TOKEN.');

            return self::FAILURE;
        }
        $resolve = (string) config('services.agente.resolve_ip');
        $api = function () use ($token, $web, $resolve): PendingRequest {
            $req = Http::withToken($token)->acceptJson()->timeout(30);
            if ($resolve !== '') {
                // La PC del agente resuelve el dominio al server viejo (caché DNS) -> forzamos la IP.
                $u = parse_url($web);
                $port = $u['port'] ?? (($u['scheme'] ?? 'https') === 'https' ? 443 : 80);
                $req = $req->withOptions(['curl' => [CURLOPT_RESOLVE => ["{$u['host']}:{$port}:{$resolve}"]]]);
            }

            return $req;
        };

        // 0) Re-reportar lo que quedó sin confirmar en la corrida anterior.
        foreach ($diario->pendientes() as $e) {
            $this->confirmar($api, $web, $diario, $e['pedido_id'], $e['base'], $e['nro']);
        }

        // 1) Traer pendientes.
        $resp = $api()->get("{$web}/api/agente/pedidos-pendientes");
        if (! $resp->successful()) {
            $this->error("No se pudieron leer los pendientes (HTTP {$resp->status()}).");

            return self::FAILURE;
        }
        $pedidos = $resp->json('pedidos', []);
        $this->info(count($pedidos) . ' pedido(s) pendiente(s) de subir a Tango.');

        // 2) Subir cada uno.
        foreach ($pedidos as $data) {
            $id = (int) $data['id'];
            $pedido = $this->hidratar($data);

            // Bases ya escritas: las que la web ya tiene + las que el diario recuerda.
            $nros = array_filter([
                'marcas'   => $data['tango_nro_marcas'] ?? null,
                'tecnocel' => $data['tango_nro_tecnocel'] ?? null,
            ]) + $diario->numerosDe($id);

            $r = $subidor->escribir($pedido, $nros, function (string $base, string $nro) use ($api, $web, $diario, $id) {
                $diario->anotar($id, $base, $nro);                       // 1º el diario (por si el POST falla)
                $this->confirmar($api, $web, $diario, $id, $base, $nro); // 2º avisar a la web
            });

            $this->line(($r['ok'] ? '  OK ' : '  ERROR ') . "{$data['numero']}: {$r['mensaje']}");
        }

        return self::SUCCESS;
    }

    /** Reporta a la web el nº de una base; si confirma, lo saca del diario. */
    private function confirmar(callable $api, string $web, RegistroSubidas $diario, int $id, string $base, string $nro): void
    {
        try {
            $resp = $api()->post("{$web}/api/agente/pedidos/{$id}/subido", ['base' => $base, 'nro' => $nro]);
            if ($resp->successful()) {
                $diario->confirmar($id, $base);
            } else {
                $this->warn("  No se pudo confirmar {$base} del pedido {$id} (HTTP {$resp->status()}); queda en el diario.");
            }
        } catch (\Throwable $e) {
            $this->warn("  Error confirmando {$base} del pedido {$id}: {$e->getMessage()}; queda en el diario.");
        }
    }

    /** Arma un Pedido transitorio (NO guardado) + sus líneas desde el JSON de la web. */
    private function hidratar(array $d): Pedido
    {
        $pedido = new Pedido([
            'numero'               => $d['numero'] ?? null,
            'cod_client'           => $d['cod_client'] ?? null,
            'razon_social'         => $d['razon_social'] ?? null,
            'dolar'                => $d['dolar'] ?? 0,
            'iva_quitado'          => $d['iva_quitado'] ?? null,
            'descuento_porcentaje' => $d['descuento_porcentaje'] ?? null,
            'cupon_codigo'         => $d['cupon_codigo'] ?? null,
            'tango_nro_marcas'     => $d['tango_nro_marcas'] ?? null,
            'tango_nro_tecnocel'   => $d['tango_nro_tecnocel'] ?? null,
        ]);
        $pedido->id = (int) $d['id'];   // WEB_ORDER_ID en Tango

        $lineas = collect($d['lineas'] ?? [])->map(fn ($l) => new PedidoLinea([
            'codigo'        => $l['codigo'] ?? '',
            'descripcion'   => $l['descripcion'] ?? '',
            'rubro'         => $l['rubro'] ?? '',
            'cantidad'      => $l['cantidad'] ?? 0,
            'cant_marcas'   => $l['cant_marcas'] ?? 0,
            'cant_tecnocel' => $l['cant_tecnocel'] ?? 0,
            'precio_usd'    => $l['precio_usd'] ?? 0,
            'precio_pesos'  => $l['precio_pesos'] ?? 0,
            'subtotal'      => $l['subtotal'] ?? 0,
        ]));
        $pedido->setRelation('lineas', $lineas);

        return $pedido;
    }
}

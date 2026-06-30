<?php

namespace App\Support\Tango;

use App\Models\Pedido;

/**
 * FASE F · Pieza 5 — Sube el pedido a Tango (escritura real).
 *
 * Resuelve en vivo el número (MAX GVA21/GVA55 +1) y el contexto del cliente (GVA14)
 * vía TangoBridge, genera el SQL con PedidoTangoSql y lo ejecuta transaccionalmente
 * por base. Idempotente POR BASE: si una base ya tiene número guardado, no la
 * reinserta (seguro ante reintentos tras un fallo parcial en un split).
 *
 * GATE: no hace nada salvo que config('tango.write_enabled') sea true.
 * Triggers verificados (2026-06-16): insertar un PEDIDO no descarga stock ni llama
 * servicios externos (TR_CLOUD_GVA21 solo rellena FKs; TR_GVA21_NOTA_PEDIDO loguea).
 */
class SubidorTango
{
    public function __construct(private TangoBridge $bridge) {}

    public static function habilitado(): bool
    {
        return (bool) config('tango.write_enabled', false);
    }

    /** Columna del pedido que guarda el nº por base. */
    private static function colNro(string $base): string
    {
        return $base === 'marcas' ? 'tango_nro_marcas' : 'tango_nro_tecnocel';
    }

    /**
     * Sube el pedido a Tango y PERSISTE el estado en el propio pedido (camino LOCAL,
     * web+Tango en la misma PC). Idempotente; pone el candado al completar.
     *
     * @return array{ok:bool, mensaje:string, numeros?:array<string,string>}
     */
    public function subir(Pedido $pedido): array
    {
        if (! self::habilitado()) {
            return ['ok' => false, 'mensaje' => 'La escritura a Tango está deshabilitada (config).'];
        }
        if ($pedido->subidoATango()) {
            return ['ok' => false, 'mensaje' => 'Este pedido ya fue subido a Tango.'];
        }

        $nros = [
            'marcas'   => $pedido->tango_nro_marcas,
            'tecnocel' => $pedido->tango_nro_tecnocel,
        ];

        // Persiste el número apenas cada base inserta OK (crash-safe).
        $r = $this->escribir($pedido, $nros, function (string $base, string $nro) use ($pedido) {
            $pedido->update([self::colNro($base) => $nro]);
        });

        if (($r['completo'] ?? false) && ! $pedido->subido_tango_at) {
            $pedido->update(['subido_tango_at' => now()]);
        }

        return [
            'ok' => $r['ok'],
            'mensaje' => $r['mensaje'],
            'numeros' => $r['ok'] ? collect($r['numeros'])->mapWithKeys(fn ($n, $b) => [$b => trim((string) $n)])->all() : [],
        ];
    }

    /**
     * Núcleo de la escritura a Tango, SIN persistir el pedido. Llama
     * `$onBaseWritten($base, $nro)` apenas cada base inserta OK (para que el llamador
     * persista/reporte antes de seguir — crash-safety en el split). Lo usa el camino
     * LOCAL (subir(), persiste en el pedido) y el AGENTE LAN (reporta a la web por API).
     *
     * Pre-flight de TODAS las bases que faltan antes de escribir nada: si una no
     * resuelve (cliente ausente en su GVA14), no se escribe medio pedido.
     *
     * @param array<string,?string> $nrosActuales  bases ya escritas (se saltan) → ['marcas'=>?, 'tecnocel'=>?]
     * @return array{ok:bool, mensaje:string, numeros:array<string,string>, completo:bool}
     */
    public function escribir(Pedido $pedido, array $nrosActuales, callable $onBaseWritten): array
    {
        if (! self::habilitado()) {
            return ['ok' => false, 'mensaje' => 'La escritura a Tango está deshabilitada (config).', 'numeros' => [], 'completo' => false];
        }

        $pedido->loadMissing('lineas');
        $bases = PedidoTangoSql::basesDe($pedido);

        // FASE 1 — pre-flight de las bases que faltan.
        $plan = [];
        foreach ($bases as $base) {
            if (! empty($nrosActuales[$base])) {
                continue;   // ya escrita en un intento anterior
            }

            $ctx = $this->bridge->contextoCliente($base, (string) $pedido->cod_client);
            if (! $ctx) {
                return ['ok' => false, 'mensaje' => "No se pudo leer el cliente {$pedido->cod_client} en Tango ({$base}). No se escribió nada.", 'numeros' => array_filter($nrosActuales), 'completo' => false];
            }

            $numero = $this->bridge->proximoNumero($base);
            if ($numero === null) {
                return ['ok' => false, 'mensaje' => "No se pudo obtener el próximo número en Tango ({$base}). No se escribió nada.", 'numeros' => array_filter($nrosActuales), 'completo' => false];
            }

            $sqlPedido = PedidoTangoSql::paraBase($pedido, $base, $ctx, $numero);
            if (! $sqlPedido) {
                continue;   // esta base no recibe renglones
            }

            $plan[$base] = $sqlPedido;
        }

        // FASE 2 — escritura. Cada base que inserta OK dispara el callback.
        $numeros = array_filter($nrosActuales);
        foreach ($plan as $base => $sqlPedido) {
            $res = $this->bridge->exec($base, $sqlPedido->sql());
            if (! ($res['ok'] ?? false)) {
                return ['ok' => false, 'mensaje' => "Error al insertar en {$base}: " . ($res['error'] ?? 'desconocido'), 'numeros' => $numeros, 'completo' => false];
            }

            $numeros[$base] = $sqlPedido->nroPedido;
            $onBaseWritten($base, $sqlPedido->nroPedido);
        }

        $completo = collect($bases)->every(fn ($b) => ! empty($numeros[$b]));

        return ['ok' => true, 'mensaje' => 'Pedido subido a Tango.', 'numeros' => $numeros, 'completo' => $completo];
    }
}

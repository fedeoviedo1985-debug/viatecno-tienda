<?php

namespace App\Support\Tango;

/**
 * Diario local del AGENTE LAN para la subida de pedidos a Tango. Anota cada base
 * escrita en Tango ANTES de confirmarla a la web; si el POST de confirmación falla,
 * la entrada queda y se re-reporta en la corrida siguiente. Además sus números
 * cuentan como "ya escritos" → el agente NUNCA reinserta una base en Tango aunque
 * la web no se haya enterado (evita pedidos duplicados en el ERP).
 *
 * Solo guarda lo NO confirmado (al confirmar se borra la entrada). Archivo local.
 */
class RegistroSubidas
{
    private function ruta(): string
    {
        return storage_path('app/tango-subidas.json');
    }

    /** @return list<array{pedido_id:int, base:string, nro:string}> */
    public function pendientes(): array
    {
        if (! is_file($this->ruta())) {
            return [];
        }

        return json_decode((string) file_get_contents($this->ruta()), true) ?: [];
    }

    private function guardar(array $entradas): void
    {
        file_put_contents($this->ruta(), json_encode(array_values($entradas), JSON_PRETTY_PRINT));
    }

    /** Números ya escritos (no confirmados) de un pedido → ['marcas'=>nro, ...]. */
    public function numerosDe(int $pedidoId): array
    {
        $out = [];
        foreach ($this->pendientes() as $e) {
            if ($e['pedido_id'] === $pedidoId) {
                $out[$e['base']] = $e['nro'];
            }
        }

        return $out;
    }

    /** Anota una base recién escrita en Tango (idempotente). */
    public function anotar(int $pedidoId, string $base, string $nro): void
    {
        foreach ($this->pendientes() as $e) {
            if ($e['pedido_id'] === $pedidoId && $e['base'] === $base) {
                return;   // ya estaba
            }
        }
        $x = $this->pendientes();
        $x[] = ['pedido_id' => $pedidoId, 'base' => $base, 'nro' => $nro];
        $this->guardar($x);
    }

    /** La web confirmó: ya no hace falta recordarla. */
    public function confirmar(int $pedidoId, string $base): void
    {
        $x = array_filter(
            $this->pendientes(),
            fn ($e) => ! ($e['pedido_id'] === $pedidoId && $e['base'] === $base),
        );
        $this->guardar($x);
    }
}

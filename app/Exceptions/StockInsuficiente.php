<?php

namespace App\Exceptions;

use RuntimeException;

// Se lanza al confirmar un pedido cuando uno o más artículos ya no tienen stock (otro
// cliente los reservó antes). Aborta la transacción → NO se crea el pedido a medias.
class StockInsuficiente extends RuntimeException
{
    /** @param array<int,string> $agotados nombres de los productos sin stock */
    public function __construct(public array $agotados)
    {
        parent::__construct('Stock insuficiente: ' . implode(', ', $agotados));
    }
}

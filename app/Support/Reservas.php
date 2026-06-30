<?php

namespace App\Support;

// Interruptor maestro del sistema de reservas de stock (decisión Lucas 2026-06-23).
// Apagado por defecto: con el flag OFF la web se comporta como antes (sin reservas,
// reajuste de precio por dólar vigente, 48 hs desde la confirmación). Se prende SOLO
// cuando Tango entrega el stock REAL por el sync. Ver memoria reservas-stock-tecnocel.
class Reservas
{
    public const FLAG = 'reservas_stock_activo';

    public static function activo(): bool
    {
        return Ajustes::bool(self::FLAG, false);
    }
}

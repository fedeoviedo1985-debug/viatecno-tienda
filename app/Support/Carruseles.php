<?php

namespace App\Support;

// Configuración de los carruseles de la home (editable desde el panel Carruseles
// por Dev y CEO). Vive en la tabla de ajustes, grupo 'carruseles'. Lo leen tanto el
// panel como CarruselesHome para mostrar/ocultar y armar cada carrusel.
class Carruseles
{
    /** Carruseles conocidos => etiqueta. */
    public const LISTA = [
        'nuevos'      => 'Nuevos ingresos',
        'futuros'     => 'Ingresos futuros',
        'destacados'  => 'Destacados',
        'ofertas'     => 'Ofertas',
        'mas_pedidos' => 'Los más pedidos',
    ];

    public static function activo(string $key): bool
    {
        return Ajustes::bool("carrusel_{$key}_activo", true);
    }

    /** Ventana en días para "Nuevos ingresos" automático (por fecha de ingreso). */
    public static function nuevosDias(): int
    {
        return max(1, (int) Ajustes::get('carrusel_nuevos_dias', '90'));
    }

    /** Origen del ranking "Los más pedidos": web | tango | ambos. */
    public static function masPedidosOrigen(): string
    {
        $o = (string) Ajustes::get('carrusel_mas_pedidos_origen', 'ambos');
        return in_array($o, ['web', 'tango', 'ambos'], true) ? $o : 'ambos';
    }
}

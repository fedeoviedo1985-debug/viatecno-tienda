<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Support\Atributos;
use Illuminate\Database\Seeder;

// Crea los "Celeste" de los bumpers azules. Caso real: el mismo código de Tango llega
// en azul Y celeste por separado, pero Tango tiene UN solo código (cargado como azul).
// El celeste se muestra como color aparte (mismo grupo que el azul → misma tarjeta),
// con su propio 'activo' para darlo de baja a mano cuando se acabe, y FACTURA con el
// código del azul (codigo_facturacion). Es web-only: el sync de Tango no lo toca
// (upsert por código, no borra). Idempotente (firstOrCreate: no pisa si ya existe).
class BumpersCelesteSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['BST07', 'BST16'] as $codAzul) {
            $azul = Producto::where('codigo', $codAzul)->first();
            if (! $azul) {
                continue;
            }

            $desc = preg_replace('/AZU$/', 'CELESTE', trim((string) $azul->descripcion));
            $codCeleste = $codAzul . 'C';

            $celeste = Producto::firstOrCreate(
                ['codigo' => $codCeleste],
                Atributos::derivar('BUMPERS', $desc) + [
                    'descripcion'        => $desc,
                    'rubro'              => 'BUMPERS',
                    'precio_usd'         => $azul->precio_usd,
                    'stock'              => $azul->stock,
                    'disponibilidad'     => $azul->disponibilidad,
                    'codigo_facturacion' => $azul->codigo,
                    'activo'             => true,
                    'web_only'           => true,   // propio de la web: Tango NO lo sincroniza ni lo barre
                ]
            );

            // Asegura el flag en los que ya existían antes de la columna web_only.
            if (! $celeste->web_only) {
                $celeste->update(['web_only' => true]);
            }
        }
    }
}

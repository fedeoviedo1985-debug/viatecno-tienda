<?php

namespace App\Console\Commands;

use App\Models\CarritoItem;
use App\Models\Cliente;
use App\Models\Producto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Migración ÚNICA post-deploy: al pasar el carrito de la sesión a la base, los
// clientes que en ese momento tenían un carrito vivo en su sesión lo perderían.
// Este comando lee las sesiones activas (driver database), extrae el carrito y el
// cupón del payload y los vuelca a carrito_items, para que nadie pierda lo cargado.
// Idempotente: no duplica renglones ya presentes (se puede correr más de una vez).
class RescatarCarritosSesiones extends Command
{
    protected $signature = 'carrito:rescatar-sesiones {--dry-run : Solo informar, sin escribir}';

    protected $description = 'Vuelca a la base los carritos que aún viven en sesiones activas (migración única).';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');

        if (! DB::getSchemaBuilder()->hasTable('sessions')) {
            $this->warn('No hay tabla sessions (el driver de sesión no es database): nada para rescatar.');

            return self::SUCCESS;
        }

        $renglones = 0;
        $clientesTocados = 0;

        DB::table('sessions')->whereNotNull('user_id')->orderBy('id')->each(function ($s) use ($dry, &$renglones, &$clientesTocados) {
            $data = @unserialize(base64_decode($s->payload), ['allowed_classes' => false]);
            if (! is_array($data)) {
                return;
            }

            $carrito = $data['carrito'] ?? [];
            $cupon = $data['carrito_cupon'] ?? null;
            if (empty($carrito) && $cupon === null) {
                return;   // sesión sin carrito (p. ej. staff): se ignora
            }

            // El user_id debe ser un CLIENTE real (no un id de staff que coincida).
            $cliente = Cliente::find($s->user_id);
            if (! $cliente) {
                return;
            }

            $tocado = false;
            foreach ($carrito as $codigo => $cant) {
                $cant = (int) $cant;
                if ($cant < 1) {
                    continue;
                }
                // Idempotente: si ya tiene ese código (re-corrida o ya sincronizado), no lo pisa.
                $existe = CarritoItem::where('cliente_id', $cliente->id)->where('codigo', $codigo)->exists();
                if ($existe) {
                    continue;
                }
                if (! $dry) {
                    CarritoItem::create([
                        'cliente_id' => $cliente->id,
                        'codigo'     => (string) $codigo,
                        'cantidad'   => $cant,
                        'precio_ref' => Producto::where('codigo', $codigo)->first()?->precioVigentePesos(),
                    ]);
                }
                $renglones++;
                $tocado = true;
            }

            if ($cupon !== null && ! $cliente->carrito_cupon) {
                if (! $dry) {
                    $cliente->update(['carrito_cupon' => $cupon]);
                }
                $tocado = true;
            }

            if ($tocado) {
                $clientesTocados++;
                $this->line(($dry ? '[DRY] ' : '')."Cliente {$cliente->cod_client}: rescatado.");
            }
        });

        $this->info(($dry ? '[DRY-RUN] ' : '')."Listo: {$renglones} renglones de {$clientesTocados} clientes.");

        return self::SUCCESS;
    }
}

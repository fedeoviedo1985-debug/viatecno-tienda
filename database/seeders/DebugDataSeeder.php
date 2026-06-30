<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Datos para el smoke headless (debug/smoke.cjs): un Dev + un cliente + un pedido
// con SPLIT (Marcas/Tecnocel) en estado editable. Idempotente. NUNCA en producción.
// Deja debug/ids.json con los ids + la clave de login para que el smoke lo lea.
class DebugDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DebugDataSeeder no corre en producción.');

            return;
        }

        // debe_cambiar_clave=false: son cuentas de prueba (smokes vía /__debug-login),
        // no deben quedar atrapadas en la pantalla de cambio obligatorio.
        $u = User::updateOrCreate(
            ['email' => 'debug@local'],
            ['name' => 'Debug Dev', 'rol' => 'dev', 'password' => Hash::make('debug'), 'activo' => true, 'debe_cambiar_clave' => false],
        );
        $ceo = User::updateOrCreate(
            ['email' => 'debug-ceo@local'],
            ['name' => 'Debug CEO', 'rol' => 'ceo', 'puede_productos' => false, 'password' => Hash::make('debug'), 'activo' => true, 'debe_cambiar_clave' => false],
        );
        $vend = User::updateOrCreate(
            ['email' => 'debug-vend@local'],
            ['name' => 'Debug Vendedor', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('debug'), 'activo' => true, 'debe_cambiar_clave' => false],
        );

        $c = Cliente::updateOrCreate(
            ['cod_client' => '99990'],
            ['razon_social' => 'CLIENTE DEBUG', 'cuit' => '20999999909', 'cod_vended' => '09',
                'password' => Hash::make('debug'), 'debe_cambiar_clave' => false,
                'autorizado_web' => true, 'habilitado' => true],
        );

        $p = Pedido::where('numero', 'P-DEBUG')->first();
        if (! $p) {
            $p = Pedido::create(['numero' => 'P-DEBUG', 'cliente_id' => $c->id, 'cod_client' => '99990',
                'razon_social' => 'CLIENTE DEBUG', 'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => 'en_armado']);
            $p->lineas()->create(['codigo' => 'DBG1', 'descripcion' => 'ITEM DEBUG UNO', 'rubro' => 'CABLES',
                'cantidad' => 10, 'cant_marcas' => 6, 'cant_tecnocel' => 4, 'precio_usd' => 1, 'precio_pesos' => 1000, 'subtotal' => 10000]);
            $p->lineas()->create(['codigo' => 'DBG2', 'descripcion' => 'ITEM DEBUG DOS', 'rubro' => 'CABLES',
                'cantidad' => 5, 'cant_marcas' => 5, 'cant_tecnocel' => 0, 'precio_usd' => 1, 'precio_pesos' => 500, 'subtotal' => 2500]);
        }

        @mkdir(base_path('debug'), 0755, true);
        file_put_contents(base_path('debug/ids.json'), json_encode([
            'base'      => 'http://127.0.0.1:8093',
            'key'       => (string) env('DEBUG_LOGIN_KEY'),
            'userId'    => $u->id,        // dev (compat con smoke.cjs)
            'dev'       => $u->id,
            'ceo'       => $ceo->id,
            'vendedor'  => $vend->id,
            'cliente'   => $c->id,
            'codClient' => $c->cod_client,
            'pedidoId'  => $p->id,
        ], JSON_PRETTY_PRINT));

        $this->command?->info("Debug data: dev={$u->id} ceo={$ceo->id} vend={$vend->id} cliente={$c->id} pedido={$p->id} → debug/ids.json");
    }
}

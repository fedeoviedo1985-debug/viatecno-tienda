<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

// Crea un CLIENTE DE PRUEBA con credenciales conocidas para testear el sitio
// (login, catálogo con precios, carrito, pedido…). Idempotente: se puede correr
// las veces que haga falta. NO corre en producción (es solo para dev/staging).
// Código 99999: no colisiona con el padrón real de Tango (máx ~10642).
class ClientePruebaSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->warn('ClientePruebaSeeder: omitido en producción.');
            return;
        }

        Cliente::updateOrCreate(
            ['cod_client' => '99999'],
            [
                'razon_social'       => 'CLIENTE DE PRUEBA',
                'localidad'          => 'MAR DEL PLATA',
                'cuit'               => '20999999990',
                'nro_lista'          => 1,
                'cod_vended'         => '02',
                'email'              => 'prueba@tecnocel.com.ar',
                'telefono'           => '2230000000',
                'password'           => 'prueba1234', // cast 'hashed' → bcrypt
                'debe_cambiar_clave' => false,         // entra directo, sin onboarding
                'autorizado_web'     => true,
                'habilitado'         => true,
            ]
        );

        $this->command->info('Cliente de prueba listo → usuario: 99999 · clave: prueba1234');
    }
}

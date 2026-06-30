<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Carga el padron de clientes desde el JSON exportado de Tango (GVA14).
// Re-ejecutable: upsert por cod_client. NO pisa la clave ni el flag de cambio
// de un cliente que ya cambio su contrasena en la web.
class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = database_path('seeders/data/clientes.json');
        if (! is_file($ruta)) {
            $this->command->error("No existe {$ruta}. Corre export-clientes-tango.ps1 primero.");
            return;
        }

        $crudo = file_get_contents($ruta);
        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', $crudo); // saca BOM de PowerShell
        $clientes = json_decode($crudo, true);

        if (! is_array($clientes)) {
            $this->command->error('clientes.json invalido.');
            return;
        }

        $nuevos = 0;
        $actualizados = 0;

        foreach ($clientes as $c) {
            $cod = trim($c['cod_client'] ?? '');
            $cuit = preg_replace('/\D/', '', $c['cuit'] ?? '');
            if ($cod === '' || $cuit === '') {
                continue;
            }

            $existente = Cliente::where('cod_client', $cod)->first();

            $datos = [
                'razon_social' => $c['razon_social'] ?? '',
                'localidad'    => $c['localidad'] ?? '',
                'cuit'         => $cuit,
                'nro_lista'    => $c['nro_lista'] ?? null,
                'cod_vended'   => $c['cod_vended'] ?? null,
                'email'        => ($c['email'] ?? '') ?: null,
                'telefono'     => ($c['telefono'] ?? '') ?: null,
                'habilitado'   => true,                          // vigencia en Tango (espejo)
            ];

            if ($existente) {
                // Respeta la clave ya elegida por el cliente: no reseteamos password
                // ni debe_cambiar_clave si el cliente ya hizo el cambio.
                // OJO: NO tocamos 'autorizado_web' en el update → si la empresa
                // deshabilitó a este cliente desde el panel, el re-seed lo respeta
                // (la web es el maestro del portón de acceso).
                // Idem cod_vended si fue REASIGNADO a mano en el panel (cod_vended_fijado).
                if ($existente->cod_vended_fijado) {
                    unset($datos['cod_vended']);
                }
                $existente->fill($datos)->save();
                $actualizados++;
            } else {
                Cliente::create($datos + [
                    'cod_client'         => $cod,
                    'password'           => Hash::make($cuit), // clave inicial = CUIT
                    'debe_cambiar_clave' => true,
                    // Alta nueva = habilitado para la web por defecto (decisión Federico:
                    // si está cargado en Tango, puede loguear). La empresa lo apaga a mano.
                    'autorizado_web'     => true,
                ]);
                $nuevos++;
            }
        }

        $this->command->info("Clientes: {$nuevos} nuevos, {$actualizados} actualizados.");
    }
}

<?php

namespace App\Console\Commands;

use App\Support\Arca\ClienteWsfe;
use App\Support\Arca\Wsaa;
use Illuminate\Console\Command;

/** Verifica la conexión con ARCA paso a paso: configuración, certificado, WSAA y WSFE. */
class ArcaDiagnostico extends Command
{
    protected $signature = 'arca:diagnostico';

    protected $description = 'Prueba la configuración y la conexión con ARCA (no emite nada).';

    public function handle(ClienteWsfe $ws): int
    {
        $entorno = config('arca.entorno');
        $this->info("Entorno: {$entorno} · CUIT: " . (config('arca.cuit') ?: '(falta)') . ' · Punto de venta: ' . (config('arca.pto_vta') ?: '(falta)'));
        $this->line('Habilitado: ' . (config('arca.habilitado') ? 'sí' : 'NO (ARCA_HABILITADO=false)'));

        $cert = (string) config('arca.cert');
        if (! is_readable($cert)) {
            $this->error("No encuentro el certificado: {$cert}");

            return self::FAILURE;
        }
        $info = openssl_x509_parse((string) file_get_contents($cert));
        $this->line('Certificado: ' . ($info['subject']['CN'] ?? '?') . ' · vence ' . date('d/m/Y', $info['validTo_time_t'] ?? 0));
        if (! openssl_x509_check_private_key((string) file_get_contents($cert), [(string) file_get_contents((string) config('arca.key')), (string) config('arca.passphrase')])) {
            $this->error('La clave privada NO corresponde al certificado.');

            return self::FAILURE;
        }

        try {
            $d = $ws->dummy();
            $this->line("WSFE servidores: app {$d['app']} · db {$d['db']} · auth {$d['auth']}");

            (new Wsaa('wsfe'))->credenciales();
            $this->line('WSAA: ticket de acceso OK');

            if (config('arca.pto_vta')) {
                $ultimo = $ws->ultimoAutorizado((int) config('arca.pto_vta'), 6);
                $this->line("Último Factura B autorizada en el PV " . config('arca.pto_vta') . ": {$ultimo}");
            }
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Conexión con ARCA OK.');

        return self::SUCCESS;
    }
}

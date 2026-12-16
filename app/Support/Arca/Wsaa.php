<?php

namespace App\Support\Arca;

/**
 * WSAA: obtiene el ticket de acceso (token + sign) firmando un TRA con el certificado
 * digital de la empresa. El TA dura 12 h y ARCA RECHAZA pedir otro mientras el anterior
 * sigue vigente ("El CEE ya posee un TA valido"), por eso se guarda en disco y se reusa.
 */
class Wsaa
{
    public function __construct(private string $servicio = 'wsfe')
    {
    }

    /** @return array{token: string, sign: string} */
    public function credenciales(): array
    {
        $ta = $this->leerTa();
        if ($ta && $ta['expira'] > time() + 600) {
            return ['token' => $ta['token'], 'sign' => $ta['sign']];
        }

        $ta = $this->pedirTa();
        $this->guardarTa($ta);

        return ['token' => $ta['token'], 'sign' => $ta['sign']];
    }

    /** Descarta el TA guardado (p.ej. si WSFE dice que las credenciales no validan). */
    public function olvidar(): void
    {
        @unlink($this->rutaTa());
    }

    private function pedirTa(): array
    {
        $cert = (string) config('arca.cert');
        $key = (string) config('arca.key');
        if (! is_readable($cert) || ! is_readable($key)) {
            throw new ArcaException("Falta el certificado o la clave privada de ARCA ({$cert} / {$key}).");
        }

        $ahora = time();
        $tra = '<?xml version="1.0" encoding="UTF-8"?><loginTicketRequest version="1.0"><header>'
            . '<uniqueId>' . $ahora . '</uniqueId>'
            . '<generationTime>' . date('c', $ahora - 600) . '</generationTime>'
            . '<expirationTime>' . date('c', $ahora + 600) . '</expirationTime>'
            . '</header><service>' . $this->servicio . '</service></loginTicketRequest>';

        $dir = sys_get_temp_dir();
        $entrada = tempnam($dir, 'tra');
        $salida = tempnam($dir, 'cms');
        try {
            file_put_contents($entrada, $tra);
            $ok = openssl_pkcs7_sign(
                $entrada, $salida,
                'file://' . str_replace(DIRECTORY_SEPARATOR, '/', realpath($cert)),
                ['file://' . str_replace(DIRECTORY_SEPARATOR, '/', realpath($key)), (string) config('arca.passphrase')],
                [], ! PKCS7_DETACHED
            );
            if (! $ok) {
                throw new ArcaException('No se pudo firmar el TRA: ' . openssl_error_string());
            }
            // La salida es S/MIME: cabeceras + línea en blanco + CMS en base64.
            $partes = preg_split("/\r?\n\r?\n/", (string) file_get_contents($salida), 2);
            $cms = trim($partes[1] ?? '');
        } finally {
            @unlink($entrada);
            @unlink($salida);
        }

        try {
            $cliente = Soap::cliente(config('arca.url.' . config('arca.entorno') . '.wsaa'), SOAP_1_1);
            $respuesta = $cliente->loginCms(['in0' => $cms]);
        } catch (\SoapFault $e) {
            throw new ArcaException('WSAA rechazó el pedido de acceso: ' . $e->getMessage(), 0, $e);
        }

        $xml = @simplexml_load_string((string) $respuesta->loginCmsReturn);
        if (! $xml) {
            throw new ArcaException('WSAA devolvió una respuesta ilegible.');
        }

        return [
            'token'  => (string) $xml->credentials->token,
            'sign'   => (string) $xml->credentials->sign,
            'expira' => strtotime((string) $xml->header->expirationTime),
        ];
    }

    private function rutaTa(): string
    {
        return rtrim((string) config('arca.ta_dir'), '/' . DIRECTORY_SEPARATOR) . '/ta-' . config('arca.entorno') . '-' . $this->servicio . '.json';
    }

    private function leerTa(): ?array
    {
        $ruta = $this->rutaTa();
        if (! is_file($ruta)) {
            return null;
        }
        $ta = json_decode((string) file_get_contents($ruta), true);

        return is_array($ta) && isset($ta['token'], $ta['sign'], $ta['expira']) ? $ta : null;
    }

    private function guardarTa(array $ta): void
    {
        $ruta = $this->rutaTa();
        @mkdir(dirname($ruta), 0700, true);
        file_put_contents($ruta, json_encode($ta), LOCK_EX);
        @chmod($ruta, 0600);
    }
}

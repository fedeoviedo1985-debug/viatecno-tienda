<?php

namespace App\Support\Arca;

/** Fábrica de SoapClient para los servidores de ARCA. */
class Soap
{
    public static function cliente(string $wsdl, int $version = SOAP_1_2): \SoapClient
    {
        // Los servidores de ARCA negocian claves DH chicas que OpenSSL 3 rechaza en su nivel
        // de seguridad por defecto ("dh key too small"): se baja a SECLEVEL=1 SOLO para ellos.
        $contexto = stream_context_create(['ssl' => ['ciphers' => 'DEFAULT@SECLEVEL=1']]);

        return new \SoapClient($wsdl, [
            'soap_version'       => $version,
            'stream_context'     => $contexto,
            'exceptions'         => true,
            'trace'              => false,
            'connection_timeout' => 20,
            'cache_wsdl'         => WSDL_CACHE_BOTH,
            'features'           => SOAP_SINGLE_ELEMENT_ARRAYS,
        ]);
    }
}

<?php

namespace App\Support\Arca;

/** Cliente real de WSFEv1 (factura electrónica, mercado interno). */
class Wsfe implements ClienteWsfe
{
    private ?\SoapClient $soap = null;

    public function __construct(private Wsaa $wsaa = new Wsaa('wsfe'))
    {
    }

    public function ultimoAutorizado(int $ptoVta, int $tipoCbte): int
    {
        $r = $this->llamar('FECompUltimoAutorizado', ['PtoVta' => $ptoVta, 'CbteTipo' => $tipoCbte]);
        $res = $r->FECompUltimoAutorizadoResult;
        $this->fallarSiHayErrores($res);

        return (int) $res->CbteNro;
    }

    public function solicitarCae(array $cabecera, array $detalle): array
    {
        $r = $this->llamar('FECAESolicitar', ['FeCAEReq' => [
            'FeCabReq' => ['CantReg' => 1] + $cabecera,
            'FeDetReq' => ['FECAEDetRequest' => [$detalle]],
        ]]);
        $res = $r->FECAESolicitarResult;

        $errores = $this->mensajes($res->Errors->Err ?? []);
        $det = $res->FeDetResp->FECAEDetResponse[0] ?? null;
        if (! $det) {
            // Sin detalle = el pedido entero no se procesó (error de cabecera/servicio).
            $this->fallarSiCredenciales($res);
            throw new ArcaException('WSFE no devolvió detalle: ' . implode(' | ', $errores));
        }

        return [
            'resultado' => (string) $det->Resultado,   // A = aprobado, R = rechazado
            'cae'       => ($det->CAE ?? '') !== '' ? (string) $det->CAE : null,
            'cae_vto'   => ($det->CAEFchVto ?? '') !== '' ? (string) $det->CAEFchVto : null,
            'errores'   => array_merge($errores, $this->mensajes($det->Observaciones->Obs ?? [])),
        ];
    }

    public function consultar(int $ptoVta, int $tipoCbte, int $numero): ?array
    {
        $r = $this->llamar('FECompConsultar', ['FeCompConsReq' => [
            'CbteTipo' => $tipoCbte, 'CbteNro' => $numero, 'PtoVta' => $ptoVta,
        ]]);
        $res = $r->FECompConsultarResult;
        $errs = $res->Errors->Err ?? [];
        foreach ($errs as $e) {
            if ((int) $e->Code === 602) {   // 602 = no existe el comprobante
                return null;
            }
        }
        $this->fallarSiHayErrores($res);
        $g = $res->ResultGet;

        return [
            'cae'       => (string) $g->CodAutorizacion,
            'cae_vto'   => (string) $g->FchVto,
            'imp_total' => (float) $g->ImpTotal,
            'doc_nro'   => (string) $g->DocNro,
            'fecha'     => (string) $g->CbteFch,
        ];
    }

    public function dummy(): array
    {
        try {
            $r = $this->soap()->FEDummy()->FEDummyResult;
        } catch (\SoapFault $e) {
            throw new ArcaException('WSFE no responde: ' . $e->getMessage(), 0, $e);
        }

        return ['app' => (string) $r->AppServer, 'db' => (string) $r->DbServer, 'auth' => (string) $r->AuthServer];
    }

    private function soap(): \SoapClient
    {
        return $this->soap ??= Soap::cliente(config('arca.url.' . config('arca.entorno') . '.wsfe'));
    }

    private function llamar(string $metodo, array $params): object
    {
        $cred = $this->wsaa->credenciales();
        $auth = ['Token' => $cred['token'], 'Sign' => $cred['sign'], 'Cuit' => (float) config('arca.cuit')];

        $previo = ini_set('default_socket_timeout', '40');
        try {
            return $this->soap()->{$metodo}(['Auth' => $auth] + $params);
        } catch (\SoapFault $e) {
            throw new ArcaException("WSFE {$metodo} falló: " . $e->getMessage(), 0, $e);
        } finally {
            ini_set('default_socket_timeout', (string) $previo);
        }
    }

    private function fallarSiHayErrores(object $res): void
    {
        $this->fallarSiCredenciales($res);
        $errores = $this->mensajes($res->Errors->Err ?? []);
        if ($errores !== []) {
            throw new ArcaException('WSFE: ' . implode(' | ', $errores));
        }
    }

    /** Errores 600-602 de token/firma: se descarta el TA para que el próximo intento pida otro. */
    private function fallarSiCredenciales(object $res): void
    {
        foreach ($res->Errors->Err ?? [] as $e) {
            if (in_array((int) $e->Code, [600, 601], true)) {
                $this->wsaa->olvidar();
                throw new ArcaException("WSFE credenciales: [{$e->Code}] {$e->Msg}");
            }
        }
    }

    /** @return string[] */
    private function mensajes(iterable $items): array
    {
        $out = [];
        foreach ($items as $i) {
            $out[] = '[' . ($i->Code ?? '?') . '] ' . ($i->Msg ?? '');
        }

        return $out;
    }
}

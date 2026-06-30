<?php

namespace App\Support\Tango;

use Illuminate\Support\Facades\Process;

/**
 * Puente PHP → PowerShell (.NET SqlClient) → Tango. La web no tiene driver sqlsrv,
 * así que toda lectura/escritura a SQL Server pasa por el script tango-run.ps1.
 * Corre en la PC de la LAN (acceso a Tango). En los tests se inyecta un fake.
 */
class TangoBridge
{
    public const DB = ['marcas' => 'MARCAS_TECNOLOGIA_SRL', 'tecnocel' => 'TECNOCEL'];

    /** Ejecuta un SELECT y devuelve ['ok'=>bool, 'rows'=>array, 'error'=>?string]. */
    public function read(string $base, string $sql): array
    {
        return $this->run($base, $sql, 'read');
    }

    /** Ejecuta un batch (INSERTs) en UNA transacción. ['ok'=>bool, 'affected'=>int, 'error'=>?string]. */
    public function exec(string $base, string $sql): array
    {
        return $this->run($base, $sql, 'exec');
    }

    /**
     * Próximo NRO_PEDIDO (entero) para una base = MAX(GVA21, GVA55)+1.
     * En Marcas se excluye GVA55.ID_GVA55=2 (formato distinto, como el V52).
     * Devuelve null si no se pudo leer.
     */
    public function proximoNumero(string $base): ?int
    {
        $filtroGva55 = $base === 'marcas' ? 'WHERE ID_GVA55 <> 2' : '';
        $sql = "SELECT (SELECT ISNULL(MAX(CAST(NRO_PEDIDO AS bigint)),0) FROM GVA21) AS g21, "
             . "(SELECT ISNULL(MAX(CAST(NRO_PEDIDO AS bigint)),0) FROM GVA55 {$filtroGva55}) AS g55";

        $r = $this->read($base, $sql);
        if (! ($r['ok'] ?? false) || empty($r['rows'])) {
            return null;
        }
        $fila = $r['rows'][0];

        return max((int) ($fila['g21'] ?? 0), (int) ($fila['g55'] ?? 0)) + 1;
    }

    /** Datos del cliente desde GVA14 para el encabezado (cod_vended/cod_transp/id_categoria_iva). */
    public function contextoCliente(string $base, string $codClient): ?ContextoTango
    {
        $cod = str_replace("'", "''", $codClient);
        $sql = "SELECT TOP 1 LTRIM(RTRIM(ISNULL(COD_VENDED,''))) AS cod_vended, "
             . "LTRIM(RTRIM(ISNULL(COD_TRANSP,''))) AS cod_transp, "
             . "ISNULL(ID_CATEGORIA_IVA,1) AS id_categoria_iva "
             . "FROM GVA14 WHERE COD_CLIENT = '{$cod}'";

        $r = $this->read($base, $sql);
        if (! ($r['ok'] ?? false) || empty($r['rows'])) {
            return null;
        }
        $f = $r['rows'][0];

        return new ContextoTango(
            codVended: (string) ($f['cod_vended'] ?? ''),
            codTransp: (string) ($f['cod_transp'] ?? '0') ?: '0',
            idCategoriaIva: (int) ($f['id_categoria_iva'] ?? 1),
        );
    }

    protected function run(string $base, string $sql, string $mode): array
    {
        if (! isset(self::DB[$base])) {
            return ['ok' => false, 'error' => "Base desconocida: {$base}"];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'tng');
        file_put_contents($tmp, $sql);
        $script = base_path('database/seeders/data/tango-run.ps1');

        try {
            $res = Process::timeout(120)->run([
                'powershell', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $script,
                '-Database', self::DB[$base], '-SqlFile', $tmp, '-Mode', $mode,
            ]);
        } finally {
            @unlink($tmp);
        }

        if (! $res->successful()) {
            return ['ok' => false, 'error' => 'PowerShell: ' . trim($res->errorOutput() ?: $res->output())];
        }

        $json = json_decode(trim($res->output()), true);
        if (! is_array($json)) {
            return ['ok' => false, 'error' => 'Respuesta no-JSON de Tango: ' . mb_substr($res->output(), 0, 300)];
        }

        return $json;
    }
}

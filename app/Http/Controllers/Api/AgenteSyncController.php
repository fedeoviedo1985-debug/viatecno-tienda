<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SyncEstado;
use Database\Seeders\CcSeeder;
use Database\Seeders\ClienteSeeder;
use Database\Seeders\CostoSeeder;
use Database\Seeders\ProductoSeeder;
use Database\Seeders\StockSeeder;
use Database\Seeders\VentaLineaSeeder;
use Database\Seeders\VentaSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Recibe del AGENTE LAN los datos de LECTURA de Tango (Mitad A del puente) y corre
 * el seeder correspondiente. El cuerpo de la request es el archivo crudo (JSON/NDJSON),
 * opcionalmente gzip (header X-Sync-Gzip: 1). Se escribe en streaming (no carga todo
 * en memoria) a un temporal, se valida, se mueve al lugar que lee el seeder y se corre.
 */
class AgenteSyncController extends Controller
{
    /** dataset => [archivo que lee el seeder, clase del seeder, tabla para el conteo]. */
    private const DATASETS = [
        'clientes'     => ['clientes.json',        ClienteSeeder::class,    'clientes'],
        'productos'    => ['productos.json',        ProductoSeeder::class,   'productos'],
        // Fase 4: sync RÁPIDO de solo el stock numérico (cada pocos min). Liviano: actualiza
        // productos.stock por código, sin tocar precio/disponibilidad/barrido.
        'stock'        => ['stock.json',            StockSeeder::class,      'productos'],
        'ventas'       => ['ventas.json',           VentaSeeder::class,      'ventas'],
        'cc'           => ['cc_movimientos.json',   CcSeeder::class,         'cc_movimientos'],
        'costos'       => ['costos.json',           CostoSeeder::class,      null],
        'venta_lineas' => ['venta_lineas.ndjson',   VentaLineaSeeder::class, 'venta_lineas'],
    ];

    /**
     * Sirve el ÚLTIMO backup de la BD (gz) para que el agente lo guarde OFFSITE en la
     * LAN (.100). Lo deja el cron diario en storage/app/backups/latest.sql.gz. Protegido
     * por el mismo token del agente (middleware 'agente'); no toma parámetros.
     */
    public function backup(): \Symfony\Component\HttpFoundation\BinaryFileResponse|JsonResponse
    {
        $ruta = storage_path('app/backups/latest.sql.gz');
        if (! is_file($ruta)) {
            return response()->json(['ok' => false, 'error' => 'no hay backup disponible todavía'], 404);
        }

        return response()->download($ruta, 'tecnocel-latest.sql.gz', ['Content-Type' => 'application/gzip']);
    }

    /**
     * Sirve el ÚLTIMO backup de las FOTOS (tar.gz de storage/app/public: fotos-color,
     * productos y la galería grupo-fotos) para que el agente lo guarde OFFSITE en la LAN
     * (.100). Lo deja el mismo cron diario que la BD en storage/app/backups/fotos-latest.tgz.
     * Mismo token del agente (middleware 'agente'); no toma parámetros.
     */
    public function backupFotos(): \Symfony\Component\HttpFoundation\BinaryFileResponse|JsonResponse
    {
        $ruta = storage_path('app/backups/fotos-latest.tgz');
        if (! is_file($ruta)) {
            return response()->json(['ok' => false, 'error' => 'no hay backup de fotos disponible todavía'], 404);
        }

        return response()->download($ruta, 'tecnocel-fotos-latest.tgz', ['Content-Type' => 'application/gzip']);
    }

    public function recibir(Request $request, string $dataset): JsonResponse
    {
        if (! isset(self::DATASETS[$dataset])) {
            return response()->json(['ok' => false, 'error' => "dataset desconocido: {$dataset}"], 422);
        }
        [$archivo, $seeder, $tabla] = self::DATASETS[$dataset];

        @set_time_limit(0);

        $dir = database_path('seeders/data');
        $destino = $dir . DIRECTORY_SEPARATOR . $archivo;
        $tmp = $destino . '.subida.tmp';

        // 1) Escribir el cuerpo (gunzip al vuelo si vino comprimido) a un temporal.
        try {
            $bytes = $request->boolean('_gz') || $request->header('X-Sync-Gzip') === '1'
                ? $this->escribirGunzip($request, $tmp)
                : $this->escribirCrudo($request, $tmp);
        } catch (\Throwable $e) {
            @unlink($tmp);
            return response()->json(['ok' => false, 'error' => 'no se pudo recibir el archivo: ' . $e->getMessage()], 422);
        }

        // 2) Guard: cuerpo vacío NO debe pisar el dataset bueno con uno vacío.
        if ($bytes === 0 || ! is_file($tmp) || filesize($tmp) === 0) {
            @unlink($tmp);
            return response()->json(['ok' => false, 'error' => 'archivo vacío; no se aplicó nada'], 422);
        }

        // 3) Validación mínima de forma (JSON empieza con { o [; NDJSON con { ).
        if (! $this->formaValida($tmp, $archivo)) {
            @unlink($tmp);
            return response()->json(['ok' => false, 'error' => 'el archivo no parece ' . pathinfo($archivo, PATHINFO_EXTENSION)], 422);
        }

        // 4) Mover a su lugar (atómico) y correr el seeder.
        if (! @rename($tmp, $destino)) {
            @unlink($tmp);
            return response()->json(['ok' => false, 'error' => 'no se pudo reemplazar el dataset'], 500);
        }

        Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);

        // Marca la frescura del dataset para el indicador "datos actualizados hace X"
        // (el aviso de la home de gestión). En el camino LOCAL viejo lo hacía tango:sync;
        // con la web en el VPS, el push es el único momento en que se sabe que sincronizó.
        $filas = $tabla ? DB::table($tabla)->count() : null;
        SyncEstado::registrar($dataset, $filas);

        return response()->json([
            'ok'      => true,
            'dataset' => $dataset,
            'archivo' => $archivo,
            'bytes'   => filesize($destino),
            'filas'   => $filas,
        ]);
    }

    /** Copia el cuerpo crudo al destino, devuelve bytes escritos. */
    private function escribirCrudo(Request $request, string $destino): int
    {
        $in = $request->getContent(true);   // resource (php://input), no carga en memoria
        $out = fopen($destino, 'wb');
        $bytes = stream_copy_to_stream($in, $out);
        fclose($out);

        return (int) $bytes;
    }

    /** Recibe gzip y lo descomprime en streaming al destino. Devuelve bytes descomprimidos. */
    private function escribirGunzip(Request $request, string $destino): int
    {
        $gzTmp = $destino . '.gz';
        $in = $request->getContent(true);
        $rawOut = fopen($gzTmp, 'wb');
        stream_copy_to_stream($in, $rawOut);
        fclose($rawOut);

        $gz = gzopen($gzTmp, 'rb');
        $out = fopen($destino, 'wb');
        $bytes = 0;
        while (! gzeof($gz)) {
            $chunk = gzread($gz, 1 << 20);   // 1 MB
            $bytes += fwrite($out, $chunk);
        }
        gzclose($gz);
        fclose($out);
        @unlink($gzTmp);

        return $bytes;
    }

    /**
     * Chequeo barato de forma sin parsear todo el archivo (puede pesar 100+ MB):
     * valida el INICIO y el CIERRE. Un archivo truncado a mitad empieza bien pero no
     * cierra → así no pisa el dataset bueno con uno incompleto.
     */
    private function formaValida(string $ruta, string $archivo): bool
    {
        $ndjson = str_ends_with($archivo, '.ndjson');

        $fh = fopen($ruta, 'rb');
        $head = ltrim(preg_replace('/^\xEF\xBB\xBF/', '', fread($fh, 8)));   // saca BOM/espacios
        $c = $head[0] ?? '';
        $okInicio = $ndjson ? $c === '{' : in_array($c, ['{', '['], true);
        if (! $okInicio) {
            fclose($fh);

            return false;
        }

        // Cola del archivo (últimos 64 KB): detecta el truncado a mitad.
        $leer = (int) min(filesize($ruta), 1 << 16);
        fseek($fh, -$leer, SEEK_END);
        $tail = rtrim((string) fread($fh, $leer));
        fclose($fh);

        if ($ndjson) {
            // La última línea no vacía debe ser un objeto JSON COMPLETO (si vino cortada, falla).
            $pos = strrpos($tail, "\n");
            $ultima = $pos !== false ? substr($tail, $pos + 1) : $tail;

            return is_array(json_decode($ultima, true));
        }

        // JSON: debe cerrar con } o ].
        return in_array(substr($tail, -1), ['}', ']'], true);
    }
}

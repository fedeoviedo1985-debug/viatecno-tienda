<?php

namespace App\Console\Commands;

use App\Models\Producto;
use Illuminate\Console\Command;

// Movimientos del catálogo en una ventana de días, para saber qué hay nuevo para vender:
//   1. ALTAS de artículo (created_at): la primera vez que el sync de Tango los trajo,
//      separando las VISIBLES para el cliente de las que no, con el motivo.
//   2. REPOSICIONES (repuesto_at): artículos viejos que volvieron a tener stock.
// Uso: php artisan altas:listar [--dias=15] [--csv=ruta.csv]
class ListarAltas extends Command
{
    protected $signature = 'altas:listar {--dias=15 : Ventana en días hacia atrás}
                                         {--csv= : Ruta donde escribir el CSV (opcional)}';

    protected $description = 'Lista altas de artículos y reposiciones de stock de los últimos N días';

    public function handle(): int
    {
        $dias = max(1, (int) $this->option('dias'));
        $desde = now()->subDays($dias)->startOfDay();

        $nuevos = Producto::where('created_at', '>=', $desde)
            ->orderByDesc('created_at')->orderBy('descripcion')->get();

        [$visibles, $ocultos] = $nuevos->partition(fn ($p) => $this->seVende($p));

        $this->info("Altas desde {$desde->format('d/m/Y')}: {$nuevos->count()} "
            . "({$visibles->count()} visibles, {$ocultos->count()} no)");

        if ($visibles->isNotEmpty()) {
            $this->newLine();
            $this->line('<comment>ARTÍCULOS NUEVOS, VISIBLES EN LA WEB</comment>');
            $this->tablaProductos($visibles, fn ($p) => $p->created_at->format('d/m'), 'Alta');
        }

        $repuestos = Producto::where('repuesto_at', '>=', $desde)
            ->where('created_at', '<', $desde)
            ->orderByDesc('repuesto_at')->orderBy('descripcion')->get()
            ->filter(fn ($p) => $this->seVende($p));

        $this->newLine();
        if ($repuestos->isNotEmpty()) {
            $this->line('<comment>VOLVIERON A TENER STOCK: ' . $repuestos->count() . '</comment>');
            $this->tablaProductos($repuestos, fn ($p) => $p->repuesto_at->format('d/m'), 'Repuesto');
        } else {
            $this->line('<comment>VOLVIERON A TENER STOCK</comment>: sin registros en esta ventana.');
            $this->line('  <fg=gray>El seguimiento de reposiciones lo sella el sync; arrancó el 17/08/2026.</>');
        }

        if ($ocultos->isNotEmpty()) {
            $this->newLine();
            $this->line('<comment>ALTAS QUE NO SE VEN (y por qué)</comment>');
            $this->table(
                ['Alta', 'Código', 'Producto', 'Motivo'],
                $ocultos->map(fn ($p) => [
                    $p->created_at->format('d/m'),
                    $p->codigo,
                    mb_strimwidth($p->descripcion, 0, 48, '…'),
                    $this->motivo($p),
                ])->all()
            );
        }

        if ($ruta = $this->option('csv')) {
            $this->escribirCsv($ruta, $nuevos, $repuestos);
            $this->newLine();
            $this->info("CSV escrito en {$ruta}");
        }

        return self::SUCCESS;
    }

    /** ¿El cliente puede comprarlo ahora mismo? */
    private function seVende(Producto $p): bool
    {
        return $p->estaPublicable() && ($p->web_only || $p->disponible() > 0);
    }

    private function tablaProductos($productos, callable $fecha, string $titulo): void
    {
        $this->table(
            [$titulo, 'Código', 'Producto', 'Marca', 'Stock', 'Precio', 'Ficha'],
            $productos->map(fn ($p) => [
                $fecha($p),
                $p->codigo,
                mb_strimwidth($p->descripcion, 0, 48, '…'),
                $p->marca ?: '-',
                $p->disponible(),
                '$' . number_format($p->precioPesos(), 0, ',', '.'),
                trim((string) $p->descripcion_tecnica) !== '' ? '✓' : '',
            ])->all()
        );
    }

    private function escribirCsv(string $ruta, $nuevos, $repuestos): void
    {
        $lineas = ['tipo;fecha;codigo;descripcion;marca;categoria;stock;precio_pesos;ficha;visible;motivo'];

        foreach ($nuevos as $p) {
            $visible = $this->seVende($p);
            $lineas[] = sprintf('alta;%s;%s;"%s";%s;%s;%d;%d;%s;%s;%s',
                $p->created_at->format('Y-m-d'), $p->codigo,
                str_replace('"', "'", $p->descripcion), $p->marca ?: '-', $p->categoria ?: '-',
                $p->disponible(), $p->precioPesos(),
                trim((string) $p->descripcion_tecnica) !== '' ? 'si' : 'no',
                $visible ? 'si' : 'no', $visible ? '' : $this->motivo($p),
            );
        }

        foreach ($repuestos as $p) {
            $lineas[] = sprintf('reposicion;%s;%s;"%s";%s;%s;%d;%d;%s;si;',
                $p->repuesto_at->format('Y-m-d'), $p->codigo,
                str_replace('"', "'", $p->descripcion), $p->marca ?: '-', $p->categoria ?: '-',
                $p->disponible(), $p->precioPesos(),
                trim((string) $p->descripcion_tecnica) !== '' ? 'si' : 'no',
            );
        }

        file_put_contents($ruta, implode("\n", $lineas) . "\n");
    }

    /** Por qué un alta no se ve en la web (puede ser más de una razón a la vez). */
    private function motivo(Producto $p): string
    {
        $motivos = [];
        if (! $p->activo) {
            $motivos[] = 'despublicado a mano';
        }
        if ($p->precio_usd <= 0 && $p->precio_pesos <= 0) {
            $motivos[] = 'sin precio';
        }
        if ($p->disponibilidad !== 'disponible') {
            $motivos[] = 'marcado ' . str_replace('_', ' ', $p->disponibilidad);
        }
        if (! $p->web_only && $p->disponible() <= 0) {
            $motivos[] = 'sin stock';
        }

        return implode(' + ', $motivos) ?: 'revisar';
    }
}

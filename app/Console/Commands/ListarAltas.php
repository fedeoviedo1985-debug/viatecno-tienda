<?php

namespace App\Console\Commands;

use App\Models\Producto;
use Illuminate\Console\Command;

// Altas del catálogo web (created_at, o sea la primera vez que el sync de Tango
// las trajo) en una ventana de días, separando las que quedaron VISIBLES para el
// cliente (publicables con stock disponible) de las que no, con el motivo.
// Uso: php artisan altas:listar [--dias=15] [--csv=ruta.csv]
class ListarAltas extends Command
{
    protected $signature = 'altas:listar {--dias=15 : Ventana en días hacia atrás}
                                         {--csv= : Ruta donde escribir el CSV (opcional)}';

    protected $description = 'Lista los productos dados de alta en la web en los últimos N días';

    public function handle(): int
    {
        $dias = max(1, (int) $this->option('dias'));
        $desde = now()->subDays($dias)->startOfDay();

        $nuevos = Producto::where('created_at', '>=', $desde)
            ->orderByDesc('created_at')->orderBy('descripcion')->get();

        [$visibles, $ocultos] = $nuevos->partition(
            fn ($p) => $p->estaPublicable() && ($p->web_only || $p->disponible() > 0)
        );

        $this->info("Altas desde {$desde->format('d/m/Y')}: {$nuevos->count()} "
            . "({$visibles->count()} visibles, {$ocultos->count()} no)");

        if ($visibles->isNotEmpty()) {
            $this->newLine();
            $this->line('<comment>VISIBLES EN LA WEB</comment>');
            $this->table(
                ['Alta', 'Código', 'Producto', 'Marca', 'Stock', 'Precio', 'Ficha'],
                $visibles->map(fn ($p) => [
                    $p->created_at->format('d/m'),
                    $p->codigo,
                    mb_strimwidth($p->descripcion, 0, 48, '…'),
                    $p->marca ?: '-',
                    $p->disponible(),
                    '$' . number_format($p->precioPesos(), 0, ',', '.'),
                    trim((string) $p->descripcion_tecnica) !== '' ? '✓' : '',
                ])->all()
            );
        }

        if ($ocultos->isNotEmpty()) {
            $this->newLine();
            $this->line('<comment>NO VISIBLES (y por qué)</comment>');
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
            $lineas = ['alta;codigo;descripcion;marca;categoria;stock;precio_pesos;ficha;visible;motivo'];
            foreach ($nuevos as $p) {
                $visible = $p->estaPublicable() && ($p->web_only || $p->disponible() > 0);
                $lineas[] = sprintf('%s;%s;"%s";%s;%s;%d;%d;%s;%s;%s',
                    $p->created_at->format('Y-m-d'),
                    $p->codigo,
                    str_replace('"', "'", $p->descripcion),
                    $p->marca ?: '-',
                    $p->categoria ?: '-',
                    $p->disponible(),
                    $p->precioPesos(),
                    trim((string) $p->descripcion_tecnica) !== '' ? 'si' : 'no',
                    $visible ? 'si' : 'no',
                    $visible ? '' : $this->motivo($p),
                );
            }
            file_put_contents($ruta, implode("\n", $lineas) . "\n");
            $this->newLine();
            $this->info("CSV escrito en {$ruta}");
        }

        return self::SUCCESS;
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

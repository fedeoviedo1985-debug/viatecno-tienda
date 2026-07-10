<?php

namespace App\Console\Commands;

use App\Models\FotoColor;
use App\Models\Producto;
use App\Support\Recolor;
use App\Support\Variante;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

// "Lista de fotos a sacar" para la biblioteca por color (/gestion/fotos-color).
// Convierte "hay que sacar fotos" en una hoja de ruta CONCRETA y priorizada:
// por cada rubro (ordenados por importancia = stock x precio), dice cuántos
// productos cubre, qué color BASE conviene fotografiar (uno recoloreable, del
// que el admin genera el resto de las variantes con un click) y qué colores
// NEUTROS (negro/blanco/gris) hay que sacar aparte porque no se recolorean.
// Salida: database/seeders/data/fotos-shot-list.csv (para imprimir/compartir).
class FotosShotList extends Command
{
    protected $signature = 'fotos:shot-list {--faltantes : Solo los rubros SIN foto todavía}';

    protected $description = 'Genera la lista priorizada de fotos a sacar para la biblioteca por color.';

    public function handle(): int
    {
        $prods = Producto::publicable()->get(['codigo', 'rubro', 'grupo', 'color', 'categoria', 'stock', 'precio_pesos', 'precio_usd', 'foto']);

        $rubros = [];
        foreach ($prods->groupBy('rubro') as $rubro => $items) {
            $colores = [];
            foreach ($items->groupBy(fn ($p) => $p->colorLabel()) as $label => $g) {
                $rep = $g->first();
                $imp = (int) $g->sum(fn ($p) => (int) $p->stock * (float) $p->precio_pesos);
                $colores[] = [
                    'color'       => $label,
                    'cubre'       => $g->count(),                                    // productos publicables con ese color en el rubro
                    'importancia' => $imp,
                    'recolorable' => Recolor::esRecolorable(Variante::hex($rep->color)),
                    'tiene_foto'  => FotoColor::rutaPara($rubro, '', $label) !== null,
                ];
            }
            usort($colores, fn ($a, $b) => $b['importancia'] <=> $a['importancia']);

            $rubros[] = [
                'categoria'   => $items->first()->categoria,
                'rubro'       => $rubro,
                'modelos'     => $items->pluck('grupo')->unique()->count(),
                'productos'   => $items->count(),
                'colores'     => $colores,
                'con_foto'    => collect($colores)->where('tiene_foto', true)->count(),
                'importancia' => (int) $items->sum(fn ($p) => (int) $p->stock * (float) $p->precio_pesos),
            ];
        }
        usort($rubros, fn ($a, $b) => $b['importancia'] <=> $a['importancia']);

        if ($this->option('faltantes')) {
            $rubros = array_values(array_filter($rubros, fn ($r) => $r['con_foto'] < count($r['colores'])));
        }

        $ruta = database_path('seeders/data/fotos-shot-list.csv');
        $out = fopen($ruta, 'w');
        fwrite($out, "\xEF\xBB\xBF");   // BOM para Excel
        fputcsv($out, ['prioridad', 'categoria', 'rubro', 'modelos', 'productos', 'color', 'cubre_productos', 'rol', 'ya_tiene_foto'], ';');

        $prioridad = 0;
        foreach ($rubros as $r) {
            $prioridad++;
            // El color BASE sugerido: el recoloreable más importante (con una foto de
            // este color, el admin genera el resto de los colores no-neutros).
            $base = collect($r['colores'])->firstWhere('recolorable', true);

            foreach ($r['colores'] as $c) {
                if ($base && $c['color'] === $base['color']) {
                    $rol = 'BASE (sacar esta; genera las demás por recoloreo)';
                } elseif (! $c['recolorable']) {
                    $rol = 'NEUTRO (sacar aparte: no se recolorea)';
                } else {
                    $rol = 'se genera desde la BASE';
                }
                fputcsv($out, [
                    $prioridad, $r['categoria'], $r['rubro'], $r['modelos'], $r['productos'],
                    $c['color'], $c['cubre'], $rol, $c['tiene_foto'] ? 'sí' : '',
                ], ';');
            }
        }
        fclose($out);

        // Resumen en pantalla: top 15 rubros por impacto. "Con foto" = foto propia
        // del producto (scraping oficial) O foto de la biblioteca por color.
        $totalProd = $prods->count();
        $conFoto = $prods->filter(fn ($p) => (string) $p->foto !== '' || FotoColor::rutaPara($p->rubro, $p->grupo, $p->colorLabel()) !== null)->count();
        $this->info(sprintf('Catálogo publicable: %d productos, %d con foto (%.1f%%).', $totalProd, $conFoto, $totalProd ? 100 * $conFoto / $totalProd : 0));
        $this->line('Top rubros por impacto (sacar la foto BASE de cada uno rinde más):');
        $this->table(
            ['#', 'Rubro', 'Modelos', 'Productos', 'Colores', 'Con foto'],
            collect($rubros)->take(15)->map(fn ($r, $i) => [
                $i + 1, mb_strimwidth($r['rubro'], 0, 40, '…'), $r['modelos'], $r['productos'], count($r['colores']), $r['con_foto'],
            ])
        );
        $this->info("Lista completa priorizada → {$ruta}");

        return self::SUCCESS;
    }
}

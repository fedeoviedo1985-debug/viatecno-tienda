<?php

namespace App\Console\Commands;

use App\Models\Producto;
use App\Support\FichaGenerica;
use Illuminate\Console\Command;

// Rellena la ficha técnica de los accesorios genéricos (vidrios, fundas, TPU, agendas)
// derivándola del propio nombre del artículo. NO investiga en la web y NO inventa datos.
//
// Por defecto NO escribe nada: sólo informa y arma una vista previa en HTML.
// Para aplicarlo hay que pasar --aplicar explícitamente.
//
//   php artisan fichas:generar                          (vista previa)
//   php artisan fichas:generar --html=preview.html      (vista previa navegable)
//   php artisan fichas:generar --aplicar                (escribe en la base)
class GenerarFichasGenericas extends Command
{
    protected $signature = 'fichas:generar
                            {--aplicar : Escribe las fichas en la base (por defecto sólo simula)}
                            {--html= : Ruta donde dejar una vista previa HTML}
                            {--muestra=3 : Ejemplos por familia a mostrar en pantalla}
                            {--solo= : Procesar sólo una familia (vidrio, silicona, agenda, ...)}';

    protected $description = 'Genera fichas técnicas de accesorios genéricos a partir del nombre del artículo';

    public function handle(): int
    {
        $aplicar = (bool) $this->option('aplicar');

        // Sólo grupos publicables SIN ficha. Las fichas a mano (specs_manual) no se tocan nunca.
        $productos = Producto::publicable()
            ->where(fn ($q) => $q->whereNull('descripcion_tecnica')->orWhere('descripcion_tecnica', ''))
            ->where('specs_manual', false)
            ->get(['id', 'codigo', 'grupo', 'descripcion', 'foto']);

        $porGrupo = $productos->groupBy(fn ($p) => trim((string) $p->grupo) !== '' ? $p->grupo : $p->codigo);

        $generadas = [];
        $sinFamilia = [];

        foreach ($porGrupo as $clave => $items) {
            $rep   = $items->first();
            $ficha = FichaGenerica::para($rep->descripcion, $rep->grupo);

            if ($ficha === null) {
                $sinFamilia[] = $rep;
                continue;
            }
            if ($this->option('solo') && $ficha['familia'] !== $this->option('solo')) {
                continue;
            }

            $generadas[] = [
                'clave'    => $clave,
                'rep'      => $rep,
                'variantes' => $items->count(),
                'ficha'    => $ficha,
            ];
        }

        $this->info(sprintf(
            'Grupos sin ficha: %d — se pueden generar %d, quedan afuera %d',
            $porGrupo->count(), count($generadas), count($sinFamilia)
        ));

        $porFamilia = collect($generadas)->groupBy(fn ($g) => $g['ficha']['familia']);
        $this->newLine();
        $this->table(
            ['Familia', 'Grupos', 'Artículos'],
            $porFamilia->map(fn ($g, $f) => [
                $f, $g->count(), $g->sum('variantes'),
            ])->sortByDesc(fn ($r) => $r[1])->values()->all()
        );

        $this->mostrarEjemplos($porFamilia, (int) $this->option('muestra'));

        if ($ruta = $this->option('html')) {
            $this->escribirHtml($ruta, $porFamilia, $sinFamilia);
            $this->newLine();
            $this->info("Vista previa: {$ruta}");
        }

        if (! $aplicar) {
            $this->newLine();
            $this->line('<comment>SIMULACIÓN: no se escribió nada.</comment> Para aplicarlo: <fg=cyan>php artisan fichas:generar --aplicar</>');

            return self::SUCCESS;
        }

        $tocados = 0;
        foreach ($generadas as $g) {
            $q = trim((string) $g['rep']->grupo) !== ''
                ? Producto::where('grupo', $g['rep']->grupo)
                : Producto::where('codigo', $g['rep']->codigo);

            $tocados += $q->where('specs_manual', false)
                ->where(fn ($x) => $x->whereNull('descripcion_tecnica')->orWhere('descripcion_tecnica', ''))
                ->update([
                    'descripcion_tecnica' => $g['ficha']['specs'],
                    'spec_fuente'         => 'generada-desde-catalogo',
                ]);
        }

        $this->newLine();
        $this->info("Fichas aplicadas: {$tocados} artículos en " . count($generadas) . ' grupos.');

        return self::SUCCESS;
    }

    private function mostrarEjemplos($porFamilia, int $cuantos): void
    {
        if ($cuantos < 1) {
            return;
        }

        foreach ($porFamilia as $familia => $grupos) {
            $this->newLine();
            $this->line("<comment>── {$familia}</comment>");
            foreach ($grupos->take($cuantos) as $g) {
                $this->line('  <fg=gray>' . $g['rep']->descripcion . '</>');
                $this->line('  <fg=cyan>' . $g['ficha']['titulo'] . '</>');
                foreach (explode("\n", $g['ficha']['specs']) as $linea) {
                    $this->line('    ' . $linea);
                }
                $this->newLine();
            }
        }
    }

    private function escribirHtml(string $ruta, $porFamilia, array $sinFamilia): void
    {
        $e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $h = [];

        $h[] = '<!doctype html><html lang="es"><head><meta charset="utf-8">';
        $h[] = '<meta name="viewport" content="width=device-width,initial-scale=1">';
        $h[] = '<title>Via Tecno — vista previa de fichas generadas</title><style>';
        $h[] = 'body{font:15px/1.55 system-ui,-apple-system,Segoe UI,sans-serif;margin:0;background:#f6f7f9;color:#111}';
        $h[] = '.wrap{max-width:1100px;margin:0 auto;padding:24px}';
        $h[] = 'h1{font-size:22px;margin:0 0 4px} .sub{color:#666;margin:0 0 24px}';
        $h[] = 'h2{font-size:15px;text-transform:uppercase;letter-spacing:.06em;color:#666;margin:32px 0 12px;border-bottom:1px solid #e3e6ea;padding-bottom:6px}';
        $h[] = '.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px}';
        $h[] = '.card{background:#fff;border:1px solid #e8eaee;border-radius:14px;padding:14px 16px}';
        $h[] = '.orig{font-size:12px;color:#8a8f98;font-family:ui-monospace,monospace;margin-bottom:8px;word-break:break-word}';
        $h[] = '.tit{font-weight:600;margin-bottom:8px}';
        $h[] = '.specs{white-space:pre-wrap;font-size:14px;color:#333}';
        $h[] = 'table{border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;font-size:14px}';
        $h[] = 'td,th{padding:7px 14px;border-bottom:1px solid #eef0f3;text-align:left}th{background:#f0f2f5}';
        $h[] = '.warn{background:#fff8e6;border:1px solid #f0dfae;border-radius:10px;padding:12px 16px;margin:16px 0}';
        $h[] = '</style></head><body><div class="wrap">';
        $h[] = '<h1>Vista previa de fichas generadas</h1>';
        $h[] = '<p class="sub">Nada de esto está aplicado todavía. Así se vería la ficha técnica en la ficha del producto.</p>';

        $totalGrupos = $porFamilia->sum(fn ($g) => $g->count());
        $totalArt    = $porFamilia->sum(fn ($g) => $g->sum('variantes'));

        $h[] = '<table><tr><th>Familia</th><th>Grupos</th><th>Artículos</th></tr>';
        foreach ($porFamilia->sortByDesc(fn ($g) => $g->count()) as $familia => $grupos) {
            $h[] = '<tr><td>' . $e($familia) . '</td><td>' . $grupos->count() . '</td><td>' . $grupos->sum('variantes') . '</td></tr>';
        }
        $h[] = '<tr><th>Total</th><th>' . $totalGrupos . '</th><th>' . $totalArt . '</th></tr></table>';

        if ($sinFamilia) {
            $h[] = '<div class="warn"><strong>' . count($sinFamilia) . ' grupos quedan afuera</strong> porque el generador no pudo '
                 . 'clasificarlos con certeza. Prefiere dejarlos sin ficha antes que ponerles una equivocada. Ejemplos: '
                 . $e(implode(' · ', array_slice(array_map(fn ($p) => $p->descripcion, $sinFamilia), 0, 8))) . '</div>';
        }

        foreach ($porFamilia->sortByDesc(fn ($g) => $g->count()) as $familia => $grupos) {
            $h[] = '<h2>' . $e($familia) . ' — ' . $grupos->count() . ' grupos</h2><div class="grid">';
            foreach ($grupos->take(12) as $g) {
                $h[] = '<div class="card">';
                $h[] = '<div class="orig">' . $e($g['rep']->descripcion) . '</div>';
                $h[] = '<div class="tit">' . $e($g['ficha']['titulo']) . '</div>';
                $h[] = '<div class="specs">' . $e($g['ficha']['specs']) . '</div>';
                $h[] = '</div>';
            }
            $h[] = '</div>';
        }

        $h[] = '</div></body></html>';

        file_put_contents($ruta, implode("\n", $h));
    }
}

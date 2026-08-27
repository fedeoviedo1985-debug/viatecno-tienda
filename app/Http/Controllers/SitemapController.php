<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Support\Categoria;
use Illuminate\Support\Facades\Cache;

// Sitemap para que Google descubra las páginas de producto. Sin esto, las 20.000 URLs
// nuevas dependerían de que el crawler las encuentre solo, cosa que con un catálogo
// paginado y filtrado por Livewire no pasa.
//
// Se parte en tramos de 20.000 URLs (el límite del protocolo es 50.000) y se cachea
// 6 horas: armarlo consulta toda la tabla de productos.
class SitemapController extends Controller
{
    private const POR_TRAMO = 20000;

    private const CACHE_MIN = 360;

    /** Índice: enlaza las páginas fijas y cada tramo de productos. */
    public function index()
    {
        $tramos = max(1, (int) ceil($this->totalGrupos() / self::POR_TRAMO));

        $urls = [route('sitemap.paginas')];
        for ($i = 1; $i <= $tramos; $i++) {
            $urls[] = route('sitemap.productos', ['tramo' => $i]);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <sitemap><loc>{$u}</loc></sitemap>\n";
        }
        $xml .= '</sitemapindex>';

        return $this->respuesta($xml);
    }

    /** Home, catálogo, categorías y páginas legales. */
    public function paginas()
    {
        $xml = Cache::remember('sitemap:paginas', now()->addMinutes(self::CACHE_MIN), function () {
            $urls = [
                [route('home'), '1.0', 'daily'],
                [route('productos'), '0.9', 'daily'],
                [route('terminos'), '0.2', 'yearly'],
                [route('privacidad'), '0.2', 'yearly'],
                [route('arrepentimiento'), '0.2', 'yearly'],
            ];

            foreach (Categoria::claves() as $clave) {
                $urls[] = [route('productos', ['categoria' => $clave]), '0.8', 'daily'];
            }

            return $this->urlset($urls);
        });

        return $this->respuesta($xml);
    }

    /** Un tramo de páginas de producto (una por grupo, que es lo que ve el cliente). */
    public function productos(int $tramo)
    {
        abort_if($tramo < 1, 404);

        $xml = Cache::remember("sitemap:productos:{$tramo}", now()->addMinutes(self::CACHE_MIN), function () use ($tramo) {
            $ids = $this->idsRepresentantes()
                ->slice(($tramo - 1) * self::POR_TRAMO, self::POR_TRAMO)
                ->values();

            if ($ids->isEmpty()) {
                return null;
            }

            $urls = Producto::whereIn('id', $ids)->get()->map(fn ($p) => [
                $p->urlPublica(),
                // Lo que se puede comprar se rastrea más seguido que lo que está de vidriera.
                $p->hayStock() ? '0.7' : '0.4',
                $p->hayStock() ? 'daily' : 'weekly',
                optional($p->updated_at)->toAtomString(),
            ])->all();

            return $this->urlset($urls);
        });

        abort_if($xml === null, 404);

        return $this->respuesta($xml);
    }

    /** Un representante por grupo (los productos sin grupo van solos). */
    private function idsRepresentantes()
    {
        return Producto::enVidriera()
            ->selectRaw('min(id) as id')
            ->groupByRaw("coalesce(nullif(grupo, ''), codigo)")
            ->pluck('id');
    }

    private function totalGrupos(): int
    {
        return Cache::remember('sitemap:total', now()->addMinutes(self::CACHE_MIN),
            fn () => $this->idsRepresentantes()->count());
    }

    /** @param array<int,array{0:string,1:string,2:string,3?:?string}> $urls */
    private function urlset(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars($u[0], ENT_XML1) . '</loc>'
                . '<changefreq>' . $u[2] . '</changefreq>'
                . '<priority>' . $u[1] . '</priority>'
                . (! empty($u[3]) ? '<lastmod>' . $u[3] . '</lastmod>' : '')
                . "</url>\n";
        }

        return $xml . '</urlset>';
    }

    private function respuesta(string $xml)
    {
        return response($xml, 200, [
            'Content-Type'  => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=21600',
        ]);
    }
}

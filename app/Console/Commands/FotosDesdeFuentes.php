<?php

namespace App\Console\Commands;

use App\Models\Producto;
use App\Support\Imagen;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

// Baja la FOTO OFICIAL de los productos que ya tienen ficha técnica verificada:
// usa la URL de la fuente (spec_fuente, página del fabricante/retailer) y toma
// su og:image. La guarda como WebP y la asigna al REPRESENTANTE del grupo (la
// tarjeta usa la primera variante con foto como fallback para todo el grupo).
// Idempotente: saltea los grupos que ya tienen foto. --forzar los repone.
class FotosDesdeFuentes extends Command
{
    protected $signature = 'fotos:desde-fuentes {--forzar : Reprocesa aunque el grupo ya tenga foto} {--limite=0 : Cortar después de N grupos (0 = todos)}';

    protected $description = 'Descarga fotos oficiales (og:image de spec_fuente) para los grupos con ficha técnica.';

    public function handle(): int
    {
        // Solo fuentes que son una URL de verdad: el generador de fichas genericas deja
        // spec_fuente = 'generada-desde-catalogo', que no tiene og:image que buscar.
        $grupos = Producto::where('spec_fuente', 'like', 'http%')
            ->orderBy('grupo')->orderBy('id')
            ->get()
            ->groupBy('grupo');

        $ok = 0; $saltados = 0; $sinImagen = 0; $errores = 0;
        $limite = (int) $this->option('limite');

        foreach ($grupos as $grupo => $variantes) {
            if ($limite > 0 && $ok >= $limite) {
                break;
            }

            $rep = $variantes->first();

            if (! $this->option('forzar') && $variantes->contains(fn ($v) => (string) $v->foto !== '')) {
                $saltados++;
                continue;
            }

            $imgUrl = $this->urlImagenDe((string) $rep->spec_fuente);
            if (! $imgUrl) {
                $sinImagen++;
                $this->line("  sin og:image: {$rep->codigo} ({$rep->spec_fuente})");
                continue;
            }

            try {
                $bytes = Http::withHeaders(['User-Agent' => self::UA])->timeout(20)->get($imgUrl)->body();
            } catch (\Throwable) {
                $errores++;
                continue;
            }

            $ruta = Imagen::guardarProductoDesdeBytes($bytes, $rep->codigo);
            if (! $ruta) {
                $sinImagen++;
                $this->line("  imagen inválida/chica: {$rep->codigo} ({$imgUrl})");
                continue;
            }

            $rep->update(['foto' => $ruta]);
            $ok++;
            $this->info("  ✓ {$rep->codigo} — " . mb_substr($rep->descripcion, 0, 50));
        }

        $this->info("Fotos: {$ok} descargadas, {$saltados} ya tenían, {$sinImagen} sin imagen usable, {$errores} errores de red.");

        return self::SUCCESS;
    }

    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';

    /** og:image (o twitter:image) de la página fuente. null si no hay o no se pudo leer. */
    private function urlImagenDe(string $fuente): ?string
    {
        // Un PDF (datasheets) no tiene og:image.
        if (str_ends_with(mb_strtolower(parse_url($fuente, PHP_URL_PATH) ?? ''), '.pdf')) {
            return null;
        }

        try {
            $html = Http::withHeaders(['User-Agent' => self::UA, 'Accept-Language' => 'es,en;q=0.8'])
                ->timeout(20)->get($fuente)->body();
        } catch (\Throwable) {
            return null;
        }

        foreach (['og:image:secure_url', 'og:image', 'twitter:image'] as $prop) {
            if (preg_match('/<meta[^>]+(?:property|name)=["\']' . preg_quote($prop, '/') . '["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)
                || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']' . preg_quote($prop, '/') . '["\']/i', $html, $m)) {
                $url = html_entity_decode(trim($m[1]));
                if (str_starts_with($url, '//')) {
                    $url = 'https:' . $url;
                }
                if (str_starts_with($url, '/')) {
                    $base = parse_url($fuente);
                    $url = $base['scheme'] . '://' . $base['host'] . $url;
                }
                if (filter_var($url, FILTER_VALIDATE_URL)) {
                    return $url;
                }
            }
        }

        return null;
    }
}

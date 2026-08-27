<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;

// Página propia de cada producto. Existe por una razón concreta: el catálogo es un
// componente Livewire con modales, y Google no indexa un modal. Sin una URL por
// artículo, tener 20.000 productos "visibles" no trae una sola visita de búsqueda.
class ProductoPublicoController extends Controller
{
    public function show(Request $request, string $slug)
    {
        // El id va al final del slug ("-p123"): resuelve aunque cambie el nombre.
        if (! preg_match('/-?p(\d+)$/', $slug, $m)) {
            abort(404);
        }

        $rep = Producto::enVidriera()->find((int) $m[1]);
        abort_if($rep === null, 404);

        // Una sola URL canónica por producto: si entraron con el slug viejo, se redirige.
        if ($slug !== $rep->slugPublico()) {
            return redirect()->route('producto', ['slug' => $rep->slugPublico()], 301);
        }

        // Todos los colores del mismo modelo se muestran juntos, como en el catálogo.
        $vars = trim((string) $rep->grupo) !== ''
            ? Producto::enVidriera()->where('grupo', $rep->grupo)->orderBy('descripcion')->get()
            : collect([$rep]);

        return view('producto', [
            'rep'         => $rep,
            'vars'        => $vars,
            'hayStock'    => $vars->contains(fn ($v) => $v->hayStock()),
            'relacionados' => $this->relacionados($rep),
        ]);
    }

    /** Del mismo rubro, priorizando lo que sí se puede comprar. */
    private function relacionados(Producto $rep)
    {
        return Producto::enVidriera()
            ->where('rubro', $rep->rubro)
            ->where('grupo', '!=', (string) $rep->grupo)
            ->orderByRaw(Producto::sqlHayStockFila() . ' desc')
            ->orderBy('descripcion')
            ->get()
            ->unique('grupo')
            ->take(8)
            ->values();
    }
}

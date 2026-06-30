<?php

namespace App\Livewire;

use App\Models\AjustePrecio;
use App\Models\AjustePrecioItem;
use App\Models\Producto;
use App\Support\Categoria;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Modificador de precios (Dev / cuenta con permiso de Productos).
 * Sube o baja el precio (precio_usd, el maestro de la web) por PORCENTAJE,
 * con alcance de lo micro a lo macro: un artículo, varios, una categoría o TODO.
 * Preview obligatoria + historial con DESHACER (guarda los precios anteriores).
 * No toca Tango (sus precios son simbólicos; la web es el maestro).
 */
class GestionPrecios extends Component
{
    /** todo | categoria | seleccion */
    public string $alcance = 'todo';

    /** Categoría elegida cuando alcance = categoria. */
    public string $categoria = 'fundas';

    /** Códigos elegidos cuando alcance = seleccion. */
    public array $seleccion = [];

    /** Buscador de artículos para la selección. */
    public string $buscar = '';

    /** subir | bajar */
    public string $direccion = 'subir';

    /** Magnitud del ajuste en % (positiva). */
    public string $porcentaje = '';

    public function mount(): void
    {
        abort_unless(Auth::guard('staff')->user()?->can('ver-precios'), 403);
    }

    public function categorias(): array
    {
        $out = [];
        foreach (Categoria::DEFINICIONES as $clave => $def) {
            $out[$clave] = $def['label'];
        }

        return $out;
    }

    /** Resultados del buscador (para agregar a la selección). */
    #[Computed]
    public function resultados()
    {
        $t = trim($this->buscar);
        if (mb_strlen($t) < 2) {
            return collect();
        }

        return Producto::query()
            ->whereNotIn('codigo', $this->seleccion)
            ->where(fn ($q) => $q->where('codigo', 'like', "%{$t}%")->orWhere('descripcion', 'like', "%{$t}%"))
            ->orderBy('codigo')->limit(10)->get(['codigo', 'descripcion', 'precio_usd']);
    }

    public function agregar(string $codigo): void
    {
        if (! in_array($codigo, $this->seleccion, true)) {
            $this->seleccion[] = $codigo;
        }
        $this->buscar = '';
        unset($this->resultados);
    }

    public function quitar(string $codigo): void
    {
        $this->seleccion = array_values(array_filter($this->seleccion, fn ($c) => $c !== $codigo));
    }

    /** Query de los productos en el alcance elegido. */
    private function scope()
    {
        $q = Producto::query();

        return match ($this->alcance) {
            'categoria' => $q->where('categoria', $this->categoria),
            'seleccion' => $q->whereIn('codigo', $this->seleccion ?: ['__none__']),
            default     => $q,   // todo
        };
    }

    /** % con signo (bajar = negativo). null si inválido. */
    private function pctConSigno(): ?float
    {
        if (! is_numeric($this->porcentaje)) {
            return null;
        }
        $p = (float) $this->porcentaje;
        if ($p <= 0) {
            return null;
        }
        if ($this->direccion === 'bajar' && $p >= 100) {
            return null;   // no permitimos dejar precios en 0 o negativos
        }

        return $this->direccion === 'bajar' ? -$p : $p;
    }

    #[Computed]
    public function cantidad(): int
    {
        return $this->scope()->count();
    }

    /** Ejemplos antes/después para la preview (hasta 5). */
    #[Computed]
    public function ejemplos(): array
    {
        $signo = $this->pctConSigno();
        if ($signo === null) {
            return [];
        }
        $factor = 1 + $signo / 100;

        return $this->scope()->orderBy('codigo')->limit(5)->get()->map(fn ($p) => [
            'codigo' => $p->codigo,
            'descripcion' => $p->descripcion,
            'antes' => (float) $p->precio_usd,
            'despues' => max(0, round((float) $p->precio_usd * $factor, 4)),
        ])->all();
    }

    public function aplicar(): void
    {
        abort_unless(Auth::guard('staff')->user()?->can('ver-precios'), 403);

        $signo = $this->pctConSigno();
        if ($signo === null) {
            $this->addError('porcentaje', 'Ingresá un porcentaje válido (mayor a 0; al bajar, menor a 100).');

            return;
        }
        if ($this->alcance === 'seleccion' && $this->seleccion === []) {
            $this->addError('seleccion', 'Elegí al menos un artículo.');

            return;
        }

        $productos = $this->scope()->get();
        if ($productos->isEmpty()) {
            $this->addError('porcentaje', 'No hay artículos en el alcance elegido.');

            return;
        }

        $factor = 1 + $signo / 100;
        $referencia = match ($this->alcance) {
            'categoria' => $this->categorias()[$this->categoria] ?? $this->categoria,
            'seleccion' => count($this->seleccion) . ' artículo(s)',
            default     => null,
        };

        DB::transaction(function () use ($productos, $factor, $signo, $referencia) {
            $ajuste = AjustePrecio::create([
                'alcance'      => $this->alcance,
                'referencia'   => $referencia,
                'porcentaje'   => $signo,
                'cantidad'     => $productos->count(),
                'aplicado_por' => Auth::guard('staff')->user()?->name,
            ]);

            $items = [];
            foreach ($productos as $p) {
                $antes = (float) $p->precio_usd;
                $despues = max(0, round($antes * $factor, 4));
                $items[] = [
                    'ajuste_precio_id' => $ajuste->id,
                    'producto_id'      => $p->id,
                    'precio_antes'     => $antes,
                    'precio_despues'   => $despues,
                ];
                $p->update(['precio_usd' => $despues, 'precio_fijado' => true]);   // web maestro: el sync no lo pisa
            }
            AjustePrecioItem::insert($items);
        });

        $verbo = $signo < 0 ? 'bajaron' : 'subieron';
        session()->flash('ok', "Listo: se {$verbo} " . abs($signo) . "% los precios de {$productos->count()} artículo(s).");
        $this->reset(['porcentaje', 'seleccion', 'buscar']);
        unset($this->cantidad, $this->ejemplos);
    }

    public function revertir(int $id): void
    {
        abort_unless(Auth::guard('staff')->user()?->can('ver-precios'), 403);

        $ajuste = AjustePrecio::with('items')->findOrFail($id);
        if ($ajuste->revertido) {
            return;
        }

        DB::transaction(function () use ($ajuste) {
            foreach ($ajuste->items as $it) {
                Producto::whereKey($it->producto_id)->update(['precio_usd' => $it->precio_antes]);
            }
            $ajuste->update(['revertido' => true, 'revertido_at' => now()]);
        });

        session()->flash('ok', "Ajuste revertido: se restauraron los precios de {$ajuste->cantidad} artículo(s).");
    }

    public function render()
    {
        return view('livewire.gestion-precios', [
            'historial' => AjustePrecio::latest()->limit(15)->get(),
        ]);
    }
}

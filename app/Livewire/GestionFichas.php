<?php

namespace App\Livewire;

use App\Models\Producto;
use App\Support\Buscador;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

// Fichas técnicas por MODELO (grupo): ver, crear y editar la descripción técnica,
// la fuente y el nombre comercial. Una ficha guardada acá queda MANUAL por defecto
// (specs_manual): el investigador automático (SpecsSeeder) no la pisa — mismo
// modelo deliberado que "Precio fijo". El sync de Tango nunca toca estos campos.
class GestionFichas extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    #[Url(except: '')]
    public string $filtro = '';   // '', 'sin_ficha', 'con_ficha', 'manuales', 'prioridad'

    // --- Edición (modal) ---
    public ?string $grupoEditando = null;   // clave del grupo (o código si el producto no tiene grupo)
    public string $eTitulo = '';
    public string $eSpecs = '';
    public string $eFuente = '';
    public bool $eManual = true;

    /** Clave de agrupación: el grupo si existe; si no, el producto es su propio "grupo". */
    private const GKEY = "COALESCE(NULLIF(grupo, ''), codigo)";

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltro(): void
    {
        $this->resetPage();
    }

    /** Todos los productos del grupo editado (la ficha es compartida por las variantes). */
    private function productosDelGrupo(string $gkey)
    {
        $q = Producto::where('grupo', $gkey);
        if ($q->exists()) {
            return $q;
        }

        return Producto::where('codigo', $gkey)
            ->where(fn ($w) => $w->whereNull('grupo')->orWhere('grupo', ''));
    }

    public function editar(string $gkey): void
    {
        $p = $this->productosDelGrupo($gkey)->orderByRaw("case when foto is not null and foto != '' then 0 else 1 end")->first();
        if (! $p) {
            return;
        }
        $this->grupoEditando = $gkey;
        $this->eTitulo = (string) $p->nombre_comercial;
        $this->eSpecs = (string) $p->descripcion_tecnica;
        $this->eFuente = (string) $p->spec_fuente;
        // Al tocar a mano, por defecto la ficha queda protegida del investigador automático.
        $this->eManual = true;
        $this->resetErrorBag();
    }

    public function cerrar(): void
    {
        $this->reset(['grupoEditando', 'eTitulo', 'eSpecs', 'eFuente']);
        $this->eManual = true;
        $this->resetErrorBag();
    }

    public function guardar(): void
    {
        $this->validate([
            'eSpecs'  => 'required|string|max:5000',
            'eTitulo' => 'nullable|string|max:150',
            'eFuente' => 'nullable|url|max:500',
        ], [], ['eSpecs' => 'ficha técnica', 'eTitulo' => 'nombre comercial', 'eFuente' => 'fuente']);

        $this->productosDelGrupo($this->grupoEditando)->update([
            'descripcion_tecnica' => trim($this->eSpecs),
            'spec_fuente'         => trim($this->eFuente) !== '' ? trim($this->eFuente) : null,
            'specs_manual'        => $this->eManual,
            'nombre_comercial'    => trim($this->eTitulo) !== '' ? trim($this->eTitulo) : null,
        ]);

        $this->cerrar();
        $this->dispatch('guardado');
    }

    /** Borra la ficha del grupo (queda de nuevo en la cola del investigador). */
    public function borrarFicha(): void
    {
        $this->productosDelGrupo($this->grupoEditando)->update([
            'descripcion_tecnica' => null,
            'spec_fuente'         => null,
            'specs_manual'        => false,
        ]);

        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function render()
    {
        $q = Producto::query();
        if (trim($this->busqueda) !== '') {
            Buscador::aplicar($q, $this->busqueda);
        }

        $gk = self::GKEY;
        $q->selectRaw("{$gk} as gkey")
            ->selectRaw('min(id) as rep_id')
            ->selectRaw('count(*) as variantes')
            ->selectRaw("max(case when descripcion_tecnica is not null and descripcion_tecnica != '' then 1 else 0 end) as con_ficha")
            ->selectRaw('max(case when specs_manual then 1 else 0 end) as manual')
            ->selectRaw("max(case when foto is not null and foto != '' then 1 else 0 end) as con_foto")
            ->selectRaw('max(case when activo then 1 else 0 end) as publicado')
            ->groupByRaw('gkey');   // por ALIAS: MariaDB (ONLY_FULL_GROUP_BY) no matchea la expresion repetida

        match ($this->filtro) {
            'sin_ficha' => $q->havingRaw('con_ficha = 0'),
            'con_ficha' => $q->havingRaw('con_ficha = 1'),
            'manuales'  => $q->havingRaw('manual = 1'),
            'prioridad' => $q->havingRaw('con_ficha = 0 and con_foto = 1'),
            default     => null,
        };

        // Primero lo editable con más valor: sin ficha y con foto arriba.
        $grupos = $q->orderByRaw('con_ficha asc, con_foto desc')->orderBy('gkey')->paginate(20);

        $reps = Producto::whereIn('id', collect($grupos->items())->pluck('rep_id'))->get()->keyBy('id');

        return view('livewire.gestion-fichas', [
            'grupos' => $grupos,
            'reps'   => $reps,
        ]);
    }
}

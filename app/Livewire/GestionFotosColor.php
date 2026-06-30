<?php

namespace App\Livewire;

use App\Models\FotoColor;
use App\Models\Producto;
use App\Support\FotoEdit;
use App\Support\Imagen;
use App\Support\Recolor;
use App\Support\Variante;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Biblioteca de fotos por color (Dev / quien gestiona productos). Se elige un tipo
 * (rubro) y se sube UNA foto por color que se reusa en todos los modelos de ese
 * rubro. Para casos donde los modelos son físicamente distintos (cables), se puede
 * subir una foto por modelo puntual (nivel grupo), que le gana a la del rubro.
 */
class GestionFotosColor extends Component
{
    use WithFileUploads;

    public string $busqueda = '';
    public string $rubro = '';

    // Modal de carga
    public string $mGrupo = '';     // '' = foto a nivel rubro (todos los modelos)
    public string $mColor = '';
    public string $mLabel = '';     // texto descriptivo para el encabezado del modal

    #[Validate('required|image|max:6144')]   // 6 MB
    public $foto = null;

    // Variantes recoloreadas pendientes de aprobación (preview antes de publicar).
    // Cada una: ['color','codigo','sw','ruta'(temp),'aprobar'(bool)].
    public array $previews = [];
    public string $baseColor = '';

    // Editor de foto (no destructivo, con preview): fondo / encuadre / realce.
    public string $edColor = '';        // '' = editor cerrado
    public string $edOriginal = '';     // ruta de la foto actual
    public string $edPreview = '';      // ruta temp del resultado
    public string $edFondo = 'no';      // 'no' | 'blanco' | 'transparente'
    public bool $edEncuadrar = false;
    public bool $edRealzar = false;

    public function elegirRubro(string $rubro): void
    {
        $this->rubro = $rubro;
        $this->reset(['mGrupo', 'mColor', 'mLabel', 'foto']);
    }

    // Se pasa el CÓDIGO de un artículo representativo (limpio en wire:click) y de él
    // se derivan grupo/color/label, evitando meter el string del grupo (que tiene
    // apóstrofes, p.ej. "AG. TAB 10' GIRA") en el atributo.
    public function abrirRubro(string $codigo): void
    {
        $p = Producto::where('codigo', $codigo)->firstOrFail();
        $this->abrir('', $p->colorLabel(), trim(mb_strtolower($this->rubro)) . ' · ' . $p->colorLabel());
    }

    public function abrirGrupo(string $codigo): void
    {
        $p = Producto::where('codigo', $codigo)->firstOrFail();
        $this->abrir($p->grupo, $p->colorLabel(), $p->nombreComercial() . ' · ' . $p->colorLabel());
    }

    private function abrir(string $grupo, string $color, string $label): void
    {
        $this->mGrupo = $grupo;
        $this->mColor = $color;
        $this->mLabel = $label;
        $this->foto = null;
        $this->resetErrorBag();
    }

    public function quitarRubro(string $codigo): void
    {
        $p = Producto::where('codigo', $codigo)->firstOrFail();
        FotoColor::borrar($this->rubro, '', $p->colorLabel());
    }

    public function quitarGrupo(string $codigo): void
    {
        $p = Producto::where('codigo', $codigo)->firstOrFail();
        FotoColor::borrar($this->rubro, $p->grupo, $p->colorLabel());
    }

    public function cerrar(): void
    {
        $this->reset(['mGrupo', 'mColor', 'mLabel', 'foto']);
        $this->resetErrorBag();
    }

    /**
     * Genera (sin IA) variantes de color a partir de la foto de UN color base, para
     * todos los colores del rubro que todavía no tienen foto y son recoloreables
     * (los neutros —negro/blanco— quedan afuera). Deja un preview para aprobar.
     */
    public function generarVariantes(string $codigoBase): void
    {
        $this->permitir();
        $base = Producto::where('codigo', $codigoBase)->firstOrFail();
        $baseColor = $base->colorLabel();
        $baseRuta = FotoColor::rutaPara($this->rubro, '', $baseColor);
        if (! $baseRuta) {
            return;   // la base tiene que tener foto
        }

        $this->descartarPreviews();

        $reps = Producto::publicable()->where('rubro', $this->rubro)->orderBy('descripcion')->get()
            ->groupBy(fn ($p) => $p->colorLabel())->map(fn ($g) => $g->first());

        foreach ($reps as $label => $rep) {
            if ($label === $baseColor || FotoColor::rutaPara($this->rubro, '', $label)) {
                continue;   // el base, o ya tiene foto
            }
            $hex = Variante::hex($rep->color);
            if (! Recolor::esRecolorable($hex)) {
                continue;   // negro/blanco/gris: no se puede recolorear → manual
            }
            $bytes = Recolor::generar($baseRuta, $hex);
            if (! $bytes) {
                continue;
            }
            $temp = 'fotos-color/_preview/' . Str::random(16) . '.webp';
            Storage::disk('public')->put($temp, $bytes);
            $this->previews[] = [
                'color' => $label, 'codigo' => $rep->codigo,
                'sw' => $rep->swatchCss(), 'ruta' => $temp, 'aprobar' => true,
            ];
        }

        $this->baseColor = $baseColor;
        if (empty($this->previews)) {
            $this->dispatch('aviso', mensaje: 'No hay colores para generar: ya tienen foto o son neutros (negro/blanco).');
        }
    }

    /** Publica las variantes aprobadas como fotos de biblioteca (marcadas como generadas). */
    public function confirmarVariantes(): void
    {
        $this->permitir();
        foreach ($this->previews as $pv) {
            if (! ($pv['aprobar'] ?? false)) {
                Storage::disk('public')->delete($pv['ruta']);
                continue;
            }
            $bytes = Storage::disk('public')->get($pv['ruta']);
            $ruta = Imagen::guardarFotoColorBytes($bytes, $this->rubro, '', $pv['color']);
            FotoColor::fijar($this->rubro, '', $pv['color'], $ruta, generada: true);
            Storage::disk('public')->delete($pv['ruta']);
        }
        $this->previews = [];
        $this->baseColor = '';
        $this->dispatch('guardado');
    }

    public function cancelarVariantes(): void
    {
        $this->descartarPreviews();
        $this->baseColor = '';
    }

    // ── Editor de foto (fondo / encuadre / realce) ───────────────────────────
    public function abrirEditor(string $codigo): void
    {
        $this->permitir();
        $p = Producto::where('codigo', $codigo)->firstOrFail();
        $color = $p->colorLabel();
        $ruta = FotoColor::rutaPara($this->rubro, '', $color);
        if (! $ruta) {
            return;
        }
        $this->limpiarPreviewEdit();
        $this->edColor = $color;
        $this->edOriginal = $ruta;
        $this->edFondo = 'no';
        $this->edEncuadrar = false;
        $this->edRealzar = false;
    }

    public function previsualizarEdicion(): void
    {
        $this->permitir();
        if ($this->edOriginal === '') {
            return;
        }
        $ops = [
            'fondo'     => $this->edFondo === 'no' ? null : $this->edFondo,
            'encuadrar' => $this->edEncuadrar,
            'realzar'   => $this->edRealzar,
        ];
        $this->limpiarPreviewEdit();
        if ($ops['fondo'] === null && ! $ops['encuadrar'] && ! $ops['realzar']) {
            return;   // sin cambios seleccionados
        }
        $out = FotoEdit::procesar(Storage::disk('public')->get($this->edOriginal), $ops);
        if (! $out) {
            return;
        }
        $temp = 'fotos-color/_preview/edit-' . Str::random(16) . '.webp';
        Storage::disk('public')->put($temp, $out);
        $this->edPreview = $temp;
    }

    public function guardarEdicion(): void
    {
        $this->permitir();
        if ($this->edPreview === '') {
            return;   // hay que previsualizar primero
        }
        // Conserva el flag 'generada' que tuviera la foto (editar no cambia su origen).
        $gen = (bool) FotoColor::where([
            'rubro' => mb_strtoupper($this->rubro), 'grupo' => '', 'color' => $this->edColor,
        ])->value('generada');

        $bytes = Storage::disk('public')->get($this->edPreview);
        $ruta = Imagen::guardarFotoColorBytes($bytes, $this->rubro, '', $this->edColor);
        FotoColor::fijar($this->rubro, '', $this->edColor, $ruta, generada: $gen);
        $this->cerrarEditor();
        $this->dispatch('guardado');
    }

    public function cerrarEditor(): void
    {
        $this->limpiarPreviewEdit();
        $this->reset(['edColor', 'edOriginal', 'edFondo', 'edEncuadrar', 'edRealzar']);
    }

    private function limpiarPreviewEdit(): void
    {
        if ($this->edPreview !== '') {
            Storage::disk('public')->delete($this->edPreview);
            $this->edPreview = '';
        }
    }

    private function descartarPreviews(): void
    {
        foreach ($this->previews as $pv) {
            Storage::disk('public')->delete($pv['ruta'] ?? '');
        }
        $this->previews = [];
    }

    private function permitir(): void
    {
        abort_unless(Auth::guard('staff')->user()?->can('gestionar-productos'), 403);
    }

    public function guardar(): void
    {
        $this->validate();
        $ruta = Imagen::guardarFotoColor($this->foto, $this->rubro, $this->mGrupo, $this->mColor);
        FotoColor::fijar($this->rubro, $this->mGrupo, $this->mColor, $ruta);
        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function render()
    {
        abort_unless(Auth::guard('staff')->user()?->can('gestionar-productos'), 403);

        // Rubros publicables (tipos), filtrables por texto.
        $rubros = Producto::publicable()
            ->select('rubro', 'categoria')
            ->distinct()
            ->orderBy('categoria')->orderBy('rubro')
            ->get()
            ->when($this->busqueda !== '', fn ($c) => $c->filter(
                fn ($r) => str_contains(mb_strtolower($r->rubro), mb_strtolower(trim($this->busqueda)))
            ))
            ->values();

        $coloresRubro = collect();
        $grupos = collect();
        $lib = collect();

        if ($this->rubro !== '') {
            $prods = Producto::publicable()->where('rubro', $this->rubro)->orderBy('descripcion')->get();

            // Colores del rubro (nivel TIPO: una foto cubre todos los modelos).
            $coloresRubro = $prods->groupBy(fn ($p) => $p->colorLabel())
                ->map(fn ($g) => ['color' => $g->first()->colorLabel(), 'sw' => $g->first()->swatchCss(), 'codigo' => $g->first()->codigo])
                ->values();

            // Modelos del rubro (nivel GRUPO: foto puntual, p.ej. cables).
            $grupos = $prods->groupBy('grupo')->map(fn ($g) => [
                'grupo'   => $g->first()->grupo,
                'label'   => $g->first()->nombreComercial(),
                'colores' => $g->groupBy(fn ($p) => $p->colorLabel())
                    ->map(fn ($cg) => ['color' => $cg->first()->colorLabel(), 'sw' => $cg->first()->swatchCss(), 'codigo' => $cg->first()->codigo])
                    ->values(),
            ])->values();

            // Fotos ya cargadas de este rubro, indexadas por "grupo|color".
            $fotos = FotoColor::where('rubro', mb_strtoupper($this->rubro))->get();
            $lib = $fotos->mapWithKeys(fn ($f) => [$f->grupo . '|' . $f->color => $f->foto]);
            $gen = $fotos->filter->generada->mapWithKeys(fn ($f) => [$f->grupo . '|' . $f->color => true]);
        }

        return view('livewire.gestion-fotos-color', [
            'rubros'       => $rubros,
            'coloresRubro' => $coloresRubro,
            'grupos'       => $grupos,
            'lib'          => $lib,
            'gen'          => $gen ?? collect(),
        ]);
    }
}

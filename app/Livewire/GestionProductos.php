<?php

namespace App\Livewire;

use App\Models\GrupoFoto;
use App\Models\Producto;
use App\Support\Buscador;
use App\Support\Imagen;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

// Gestión de productos (Dev, Fase D): buscar, publicar/despublicar, destacar,
// editar precio (USD: la web es el maestro de precios) y nombre, y subir fotos.
class GestionProductos extends Component
{
    use WithPagination;
    use WithFileUploads;

    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    #[Url(except: '')]
    public string $filtro = '';   // '', 'sin_foto', 'inactivos', 'destacados'

    // --- Edición (modal) ---
    public ?int $editandoId = null;
    public string $eNombre = '';

    #[Validate('required|numeric|min:0')]
    public $ePrecioPesos = 0;

    #[Validate('nullable|numeric|min:0')]
    public $eCostoUsd = '';

    /** Fijar el precio a mano: si esta en true, el sync de Tango NO lo pisa. */
    public bool $ePrecioFijo = false;

    #[Validate('nullable|image|max:6144')]   // 6 MB, cualquier formato de imagen
    public $foto = null;

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltro(): void
    {
        $this->resetPage();
    }

    public function toggleActivo(int $id): void
    {
        $p = Producto::find($id);
        if ($p) {
            $p->update(['activo' => ! $p->activo]);
        }
    }

    public function toggleDestacado(int $id): void
    {
        $p = Producto::find($id);
        if ($p) {
            $p->update(['destacado' => ! $p->destacado]);
        }
    }

    /** Marca/desmarca "Nuevo ingreso" (carrusel de la home). */
    public function toggleNuevo(int $id): void
    {
        $p = Producto::find($id);
        if ($p) {
            $p->update(['nuevo' => ! $p->nuevo]);
        }
    }

    /** Marca/desmarca "Oferta" (carrusel de la home). */
    public function toggleOferta(int $id): void
    {
        $p = Producto::find($id);
        if ($p) {
            $p->update(['oferta' => ! $p->oferta]);
        }
    }

    /** Fija la disponibilidad a mano (gana sobre el snapshot del Excel; no la pisa el re-seed). */
    public function cambiarDisponibilidad(int $id, string $valor): void
    {
        if (! in_array($valor, ['disponible', 'en_camino', 'sin_stock'], true)) {
            return;
        }
        $p = Producto::find($id);
        if ($p) {
            $p->update(['disponibilidad' => $valor, 'disp_fijada' => true]);
        }
    }

    public function editar(int $id): void
    {
        $p = Producto::findOrFail($id);
        $this->editandoId = $p->id;
        $this->eNombre = $p->nombre_comercial ?? $p->nombreComercial();
        $this->ePrecioPesos = (int) round($p->precioPesos());
        $this->eCostoUsd = $p->costo_usd !== null ? (float) $p->costo_usd : '';
        $this->ePrecioFijo = (bool) $p->precio_fijado;
        $this->foto = null;
        $this->resetErrorBag();
    }

    public function cerrar(): void
    {
        $this->reset(['editandoId', 'eNombre', 'ePrecioPesos', 'eCostoUsd', 'ePrecioFijo', 'foto']);
        $this->resetErrorBag();
    }

    public function guardar(): void
    {
        $this->validate();
        $p = Producto::findOrFail($this->editandoId);

        $datos = [
            'nombre_comercial' => trim($this->eNombre) !== '' ? trim($this->eNombre) : null,
        ];

        // Precio y costo: solo si la cuenta puede ver/editar precios (un vendedor con
        // puede_productos gestiona catálogo/fotos pero NO toca precios ni costos).
        if (\Illuminate\Support\Facades\Auth::guard('staff')->user()?->can('ver-precios')) {
            $datos['precio_pesos'] = $this->ePrecioPesos;   // Via Tecno: precio final en pesos (IVA incl.)
            $datos['precio_fijado'] = $this->ePrecioFijo;   // solo queda fijo si el admin lo tildo; si no, manda el sync
            $datos['costo_usd'] = $this->eCostoUsd !== '' ? $this->eCostoUsd : null;
        }

        if ($this->foto) {
            $datos['foto'] = Imagen::guardarProducto($this->foto, $p->codigo);
        }

        $p->update($datos);
        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function quitarFoto(int $id): void
    {
        $p = Producto::find($id);
        if ($p && $p->foto) {
            Storage::disk('public')->delete($p->foto);
            $p->update(['foto' => null]);
        }
    }

    // --- Galería de fotos del MODELO (grupo): extra, compartidas por todos los colores ---
    public ?int $fotosId = null;        // producto cuyo grupo gestionamos
    public $nuevaFotoModelo = null;     // archivo a agregar

    public function abrirFotos(int $id): void
    {
        $this->fotosId = Producto::find($id)?->id;
        $this->nuevaFotoModelo = null;
        $this->resetErrorBag();
    }

    public function cerrarFotos(): void
    {
        $this->reset(['fotosId', 'nuevaFotoModelo']);
        $this->resetErrorBag();
    }

    public function agregarFotoModelo(): void
    {
        $this->validate(['nuevaFotoModelo' => ['required', 'image', 'max:6144']], [], ['nuevaFotoModelo' => 'foto']);
        $p = Producto::findOrFail($this->fotosId);

        $ruta = Imagen::guardarGrupoFoto($this->nuevaFotoModelo, $p->grupo);
        $orden = (int) GrupoFoto::where('grupo', $p->grupo)->max('orden') + 1;
        GrupoFoto::create(['grupo' => $p->grupo, 'ruta' => $ruta, 'orden' => $orden]);

        $this->nuevaFotoModelo = null;
        $this->dispatch('guardado');
    }

    public function quitarFotoModelo(int $grupoFotoId): void
    {
        $f = GrupoFoto::find($grupoFotoId);
        if ($f) {
            Storage::disk('public')->delete($f->ruta);   // nombre único → borrarlo es seguro
            $f->delete();
            $this->dispatch('guardado');
        }
    }

    public function render()
    {
        $q = Producto::query()->orderBy('codigo');

        if (trim($this->busqueda) !== '') {
            Buscador::aplicar($q, $this->busqueda);
        }
        match ($this->filtro) {
            'sin_foto'    => $q->whereNull('foto'),
            'inactivos'   => $q->where('activo', false),
            'destacados'  => $q->where('destacado', true),
            'sin_stock'   => $q->where('disponibilidad', '!=', 'disponible'),
            default       => null,
        };

        return view('livewire.gestion-productos', [
            'productos' => $q->paginate(20),
        ]);
    }
}

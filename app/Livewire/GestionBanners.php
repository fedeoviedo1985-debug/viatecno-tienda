<?php

namespace App\Livewire;

use App\Models\Banner;
use App\Support\Imagen;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

// Gestión de banners del hero (Dev): crear, subir imagen (WebP), editar texto/link,
// activar/desactivar, ordenar y borrar. El hero de la home muestra los activos.
class GestionBanners extends Component
{
    use WithFileUploads;

    public ?int $editandoId = null;
    public string $eTitulo = '';
    public string $eSubtitulo = '';
    public string $eLink = '';

    #[Validate('nullable|image|max:6144')]
    public $foto = null;

    public function crear(): void
    {
        $banner = Banner::create([
            'orden'  => (int) Banner::max('orden') + 1,
            'activo' => true,
        ]);
        $this->editar($banner->id);
    }

    public function editar(int $id): void
    {
        $b = Banner::findOrFail($id);
        $this->editandoId = $b->id;
        $this->eTitulo = (string) $b->titulo;
        $this->eSubtitulo = (string) $b->subtitulo;
        $this->eLink = (string) $b->link;
        $this->foto = null;
        $this->resetErrorBag();
    }

    public function cerrar(): void
    {
        $this->reset(['editandoId', 'eTitulo', 'eSubtitulo', 'eLink', 'foto']);
        $this->resetErrorBag();
    }

    public function guardar(): void
    {
        $this->validate();
        $b = Banner::findOrFail($this->editandoId);

        $datos = [
            'titulo'    => trim($this->eTitulo) !== '' ? trim($this->eTitulo) : null,
            'subtitulo' => trim($this->eSubtitulo) !== '' ? trim($this->eSubtitulo) : null,
            'link'      => trim($this->eLink) !== '' ? trim($this->eLink) : null,
        ];

        if ($this->foto) {
            $datos['imagen'] = Imagen::guardarBanner($this->foto, 'banner-' . $b->id);
        }

        $b->update($datos);
        $this->cerrar();
        $this->dispatch('guardado');
    }

    public function toggleActivo(int $id): void
    {
        $b = Banner::find($id);
        if ($b) {
            $b->update(['activo' => ! $b->activo]);
        }
    }

    /** Mueve el banner en el orden ($dir = -1 sube, +1 baja) intercambiando con el vecino. */
    public function mover(int $id, int $dir): void
    {
        $b = Banner::find($id);
        if (! $b) {
            return;
        }
        $vecino = Banner::where('orden', $dir < 0 ? '<' : '>', $b->orden)
            ->orderBy('orden', $dir < 0 ? 'desc' : 'asc')
            ->first();
        if ($vecino) {
            [$b->orden, $vecino->orden] = [$vecino->orden, $b->orden];
            $b->save();
            $vecino->save();
        }
    }

    public function eliminar(int $id): void
    {
        $b = Banner::find($id);
        if ($b) {
            if ($b->imagen) {
                Storage::disk('public')->delete($b->imagen);
            }
            $b->delete();
        }
    }

    public function render()
    {
        return view('livewire.gestion-banners', [
            'banners' => Banner::orderBy('orden')->orderBy('id')->get(),
        ]);
    }
}

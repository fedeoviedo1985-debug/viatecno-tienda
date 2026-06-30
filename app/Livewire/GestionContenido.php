<?php

namespace App\Livewire;

use App\Models\Ajuste;
use App\Support\Ajustes;
use App\Support\Imagen;
use Livewire\Component;
use Livewire\WithFileUploads;

// Panel de contenido editable (Dev): edita los ajustes agrupados (datos de
// empresa, barra superior, popup, módulos on/off). La web LEE estos valores en vivo.
class GestionContenido extends Component
{
    use WithFileUploads;

    /** valores[clave] = valor editado (string; los bool viajan como '1'/'0'). */
    public array $valores = [];

    /** fotos[clave] = archivo subido para ajustes de tipo 'imagen'. */
    public array $fotos = [];

    public function mount(): void
    {
        foreach (Ajuste::where('grupo', '!=', 'carruseles')->get() as $a) {
            // Los bool se cargan como booleano real para que el checkbox marque bien
            // (la string '0' en JS es truthy y dejaría módulos apagados como "encendidos").
            $this->valores[$a->clave] = $a->tipo === 'bool'
                ? Ajustes::bool($a->clave)
                : $a->valor;
        }
    }

    public function guardar(): void
    {
        $this->validate(['fotos.*' => 'nullable|image|max:6144']);

        $tipos = Ajuste::pluck('tipo', 'clave');

        foreach ($this->valores as $clave => $valor) {
            // Las imágenes se manejan aparte: no pisar la ruta guardada con el form.
            if (($tipos[$clave] ?? '') === 'imagen') {
                continue;
            }
            Ajustes::set($clave, $valor === null ? '' : (string) $valor);
        }

        foreach ($this->fotos as $clave => $archivo) {
            if ($archivo) {
                $ruta = Imagen::guardarAjuste($archivo, $clave);
                Ajustes::set($clave, $ruta);
                $this->valores[$clave] = $ruta;
            }
        }

        $this->reset('fotos');
        $this->dispatch('guardado');
    }

    /** Quita la imagen de un ajuste de tipo 'imagen'. */
    public function quitarImagen(string $clave): void
    {
        Ajustes::set($clave, '');
        $this->valores[$clave] = '';
    }

    public function render()
    {
        // Agrupados y ordenados para mostrarlos por sección.
        $grupos = Ajuste::where('grupo', '!=', 'carruseles')->orderBy('grupo')->orderBy('orden')->get()->groupBy('grupo');

        return view('livewire.gestion-contenido', [
            'grupos' => $grupos,
            'titulosGrupo' => [
                'empresa'       => 'Datos de la empresa',
                'institucional' => 'Sobre nosotros',
                'barra'         => 'Barra superior',
                'popup'         => 'Popup / aviso',
                'modulos'       => 'Módulos',
            ],
        ]);
    }
}

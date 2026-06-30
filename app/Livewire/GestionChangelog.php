<?php

namespace App\Livewire;

use App\Models\Changelog;
use Livewire\Component;

// Changelog / Novedades del proyecto (lo ven Dev y CEO). SOLO LECTURA: NO se puede
// crear, editar ni borrar desde la web —ni siquiera el Dev— para que el registro de lo
// que se hizo no se pueda falsear/malversar. Se mantiene únicamente desde el código
// (database/seeders/ChangelogSeeder.php).
class GestionChangelog extends Component
{
    public function render()
    {
        return view('livewire.gestion-changelog', [
            'entradas' => Changelog::orderByDesc('fecha')->orderByDesc('id')->get(),
        ]);
    }
}

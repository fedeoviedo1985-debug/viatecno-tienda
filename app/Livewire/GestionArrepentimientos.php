<?php

namespace App\Livewire;

use App\Models\Arrepentimiento;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// Bandeja de solicitudes del Botón de Arrepentimiento (Res. 424/2020). El staff
// las gestiona (contactar, coordinar devolución/reintegro) y las marca atendidas.
class GestionArrepentimientos extends Component
{
    public function marcarAtendido(int $id): void
    {
        Arrepentimiento::where('id', $id)->whereNull('atendido_at')->update([
            'atendido_at'  => now(),
            'atendido_por' => Auth::guard('staff')->user()?->nombre ?? 'staff',
        ]);
    }

    public function render()
    {
        return view('livewire.gestion-arrepentimientos', [
            'solicitudes' => Arrepentimiento::orderByRaw('atendido_at IS NOT NULL')->latest()->get(),
        ]);
    }
}

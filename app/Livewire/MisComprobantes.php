<?php

namespace App\Livewire;

use App\Models\Venta;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

// Comprobantes del cliente: sus compras en Tango (factura de Marcas / remito de
// Tecnocel) para buscar y descargar. Acotado a SU número de cliente.
class MisComprobantes extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $cod = Auth::user()->cod_client;

        $q = Venta::where('cod_client', $cod)->orderByDesc('fecha_emis');

        if (trim($this->busqueda) !== '') {
            $b = trim($this->busqueda);
            $q->where('n_comp', 'like', "%{$b}%");
        }

        return view('livewire.mis-comprobantes', [
            'comprobantes' => $q->paginate(20),
        ]);
    }
}

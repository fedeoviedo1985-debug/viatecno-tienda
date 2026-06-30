<?php

namespace App\Livewire;

use App\Models\Cliente;
use App\Models\Sugerencia;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

// El cliente sugiere productos que le gustaría que la empresa traiga.
class Sugerir extends Component
{
    #[Validate('required|string|min:3|max:500')]
    public string $texto = '';

    public function enviar(): void
    {
        $this->validate();

        /** @var Cliente $c */
        $c = Auth::user();
        Sugerencia::create([
            'cliente_id'   => $c->id,
            'cod_client'   => $c->cod_client,
            'razon_social' => $c->razon_social,
            'cod_vended'   => $c->cod_vended,
            'texto'        => trim($this->texto),
        ]);

        $this->texto = '';
        $this->dispatch('sugerencia-enviada');
    }

    public function render()
    {
        return view('livewire.sugerir', [
            'mias' => Sugerencia::where('cliente_id', Auth::id())->latest()->get(),
        ]);
    }
}

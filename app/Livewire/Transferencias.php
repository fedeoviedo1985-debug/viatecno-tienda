<?php

namespace App\Livewire;

use App\Models\CuentaBancaria;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// Cuentas para transferir: las VEN clientes y vendedores (con botón copiar);
// las EDITA solo el Dev. Un mismo componente sirve a ambos contextos (guard web
// para el cliente, guard staff para el panel) — el modo edición se habilita solo
// si el que mira es Dev del staff.
class Transferencias extends Component
{
    public bool $editando = false;
    public ?int $editId = null;

    public array $f = [
        'banco' => '', 'titular' => 'Marcas Tecnología S.R.L', 'cuit' => '30-70867995-6',
        'tipo_cuenta' => '', 'numero' => '', 'clave_tipo' => 'CBU', 'clave' => '',
        'alias' => '', 'nota' => '', 'orden' => 0, 'activo' => true,
    ];

    private function esDev(): bool
    {
        return (bool) Auth::guard('staff')->user()?->esDev();
    }

    public function nuevo(): void
    {
        abort_unless($this->esDev(), 403);
        $this->reset('f', 'editId');
        $this->f['clave_tipo'] = 'CBU';
        $this->f['titular'] = 'Marcas Tecnología S.R.L';
        $this->f['cuit'] = '30-70867995-6';
        $this->editando = true;
        $this->resetErrorBag();
    }

    public function editar(int $id): void
    {
        abort_unless($this->esDev(), 403);
        $c = CuentaBancaria::findOrFail($id);
        $this->editId = $c->id;
        $this->f = $c->only(array_keys($this->f));
        $this->editando = true;
        $this->resetErrorBag();
    }

    public function guardar(): void
    {
        abort_unless($this->esDev(), 403);
        $this->validate([
            'f.banco'      => ['required', 'string', 'max:60'],
            'f.clave_tipo' => ['required', 'in:CBU,CVU'],
            'f.clave'      => ['required', 'string', 'max:30'],
            'f.alias'      => ['nullable', 'string', 'max:60'],
        ]);

        $datos = $this->f;
        $datos['activo'] = (bool) ($datos['activo'] ?? true);

        if ($this->editId) {
            CuentaBancaria::findOrFail($this->editId)->update($datos);
        } else {
            CuentaBancaria::create($datos);
        }

        $this->editando = false;
        $this->dispatch('guardado');
    }

    public function eliminar(int $id): void
    {
        abort_unless($this->esDev(), 403);
        CuentaBancaria::where('id', $id)->delete();
    }

    public function cerrar(): void
    {
        $this->editando = false;
        $this->resetErrorBag();
    }

    public function render()
    {
        $esDev = $this->esDev();
        $cuentas = $esDev
            ? CuentaBancaria::orderBy('orden')->orderBy('id')->get()
            : CuentaBancaria::activas()->get();

        return view('livewire.transferencias', compact('cuentas', 'esDev'));
    }
}

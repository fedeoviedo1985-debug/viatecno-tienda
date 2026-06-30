<?php

namespace App\Livewire;

use App\Models\Cupon;
use Illuminate\Validation\Rule;
use Livewire\Component;

// Gestión de cupones (Dev/CEO — ruta rol:dev,ceo). % de descuento y/o envío
// gratis, con monto mínimo y vigencia.
class GestionCupones extends Component
{
    public bool $editando = false;
    public ?int $editId = null;

    public array $f = [
        'codigo' => '', 'descripcion' => '', 'porcentaje' => 0, 'envio_gratis' => false,
        'monto_minimo' => 0, 'desde' => '', 'hasta' => '', 'usos_max' => '', 'activo' => true,
    ];

    public function nuevo(): void
    {
        $this->reset('f', 'editId');
        $this->f['activo'] = true;
        $this->editando = true;
        $this->resetErrorBag();
    }

    public function editar(int $id): void
    {
        $c = Cupon::findOrFail($id);
        $this->editId = $c->id;
        $this->f = [
            'codigo' => $c->codigo, 'descripcion' => $c->descripcion,
            'porcentaje' => (float) $c->porcentaje, 'envio_gratis' => (bool) $c->envio_gratis,
            'monto_minimo' => (int) $c->monto_minimo,
            'desde' => $c->desde?->format('Y-m-d') ?? '', 'hasta' => $c->hasta?->format('Y-m-d') ?? '',
            'usos_max' => $c->usos_max ?? '', 'activo' => (bool) $c->activo,
        ];
        $this->editando = true;
        $this->resetErrorBag();
    }

    public function guardar(): void
    {
        $this->validate([
            'f.codigo'       => ['required', 'string', 'max:40', Rule::unique('cupones', 'codigo')->ignore($this->editId)],
            'f.porcentaje'   => ['numeric', 'min:0', 'max:100'],
            'f.monto_minimo' => ['numeric', 'min:0'],
            'f.desde'        => ['nullable', 'date'],
            'f.hasta'        => ['nullable', 'date'],
            'f.usos_max'     => ['nullable', 'integer', 'min:1'],
        ]);

        $datos = [
            'codigo'       => mb_strtoupper(trim($this->f['codigo'])),
            'descripcion'  => trim($this->f['descripcion']),
            'porcentaje'   => (float) $this->f['porcentaje'],
            'envio_gratis' => (bool) $this->f['envio_gratis'],
            'monto_minimo' => (int) $this->f['monto_minimo'],
            'desde'        => $this->f['desde'] ?: null,
            'hasta'        => $this->f['hasta'] ?: null,
            'usos_max'     => $this->f['usos_max'] !== '' ? (int) $this->f['usos_max'] : null,
            'activo'       => (bool) $this->f['activo'],
        ];

        if ($this->editId) {
            Cupon::findOrFail($this->editId)->update($datos);
        } else {
            Cupon::create($datos);
        }

        $this->editando = false;
        $this->dispatch('guardado');
    }

    public function toggleActivo(int $id): void
    {
        $c = Cupon::find($id);
        if ($c) {
            $c->update(['activo' => ! $c->activo]);
        }
    }

    public function eliminar(int $id): void
    {
        Cupon::where('id', $id)->delete();
    }

    public function cerrar(): void
    {
        $this->editando = false;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.gestion-cupones', [
            'cupones' => Cupon::orderByDesc('activo')->orderBy('codigo')->get(),
        ]);
    }
}

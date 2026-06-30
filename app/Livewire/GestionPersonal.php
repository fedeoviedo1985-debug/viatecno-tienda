<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

// Gestión de personal interno (SOLO Dev — la ruta está gateada con rol:dev).
// Alta/edición de staff: nombre, email, rol (dev/ceo/vendedor), código de
// vendedor (para el aislamiento de datos) y activar/desactivar. Fase E1.
class GestionPersonal extends Component
{
    public bool $mostrandoModal = false;
    public ?int $editandoId = null;
    public string $eName = '';
    public string $eEmail = '';
    public string $eRol = 'vendedor';
    public string $eCodVended = '';
    public string $ePassword = '';

    // SOLO Dev. Guard explícito (además del rol:dev de la ruta y del persistente en
    // Livewire): sin un mount exitoso no hay snapshot → no se pueden llamar los métodos
    // (alta/edición de staff, cambio de rol, reset de clave).
    public function mount(): void
    {
        abort_unless(Auth::guard('staff')->user()?->esDev(), 403);
    }

    public function nuevo(): void
    {
        $this->reset(['editandoId', 'eName', 'eEmail', 'eCodVended', 'ePassword']);
        $this->eRol = 'vendedor';
        $this->resetErrorBag();
        $this->mostrandoModal = true;
    }

    public function editar(int $id): void
    {
        $u = User::findOrFail($id);
        $this->editandoId = $u->id;
        $this->eName = $u->name;
        $this->eEmail = $u->email;
        $this->eRol = $u->rol;
        $this->eCodVended = (string) ($u->cod_vended ?? '');
        $this->ePassword = '';
        $this->resetErrorBag();
        $this->mostrandoModal = true;
    }

    public function cerrar(): void
    {
        $this->reset(['editandoId', 'eName', 'eEmail', 'eCodVended', 'ePassword', 'mostrandoModal']);
        $this->resetErrorBag();
    }

    protected function rules(): array
    {
        return [
            'eName'  => ['required', 'string', 'max:120'],
            'eEmail' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->editandoId)],
            'eRol'   => ['required', Rule::in(array_keys(User::ROLES))],
            // El código de vendedor es obligatorio para el rol vendedor (es el gancho del aislamiento).
            'eCodVended' => [Rule::requiredIf($this->eRol === 'vendedor'), 'nullable', 'string', 'max:10'],
            // Clave: obligatoria al crear; opcional al editar (si se deja vacía, no se cambia).
            'ePassword'  => [$this->editandoId ? 'nullable' : 'required', 'nullable', 'string', 'min:6'],
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        $datos = [
            'name'       => trim($this->eName),
            'email'      => trim($this->eEmail),
            'rol'        => $this->eRol,
            'cod_vended' => $this->eRol === 'vendedor' ? trim($this->eCodVended) : null,
        ];

        if ($this->ePassword !== '') {
            $datos['password'] = Hash::make($this->ePassword);
            // Clave puesta por el Dev (alta o reset) → el usuario la cambia al entrar.
            $datos['debe_cambiar_clave'] = true;
        }

        if ($this->editandoId) {
            $u = User::findOrFail($this->editandoId);
            // No permitir que el Dev logueado se cambie a sí mismo el rol (no autoexcluirse).
            if ($u->id === Auth::guard('staff')->id() && $datos['rol'] !== 'dev') {
                $this->addError('eRol', 'No podés quitarte a vos mismo el rol de Dev.');
                return;
            }
            $u->update($datos);
        } else {
            User::create($datos + ['activo' => true]);
        }

        $this->cerrar();
        $this->dispatch('guardado');
    }

    /** Activa/desactiva a un miembro del staff (no a uno mismo). */
    public function toggleActivo(int $id): void
    {
        if ($id === Auth::guard('staff')->id()) {
            $this->addError('general', 'No podés desactivarte a vos mismo.');
            return;
        }
        $u = User::find($id);
        if ($u) {
            $u->update(['activo' => ! $u->activo]);
            $this->dispatch('guardado');
        }
    }

    /** Concede/revoca el permiso de gestionar e importar productos. El Dev ya puede siempre. */
    public function togglePuedeProductos(int $id): void
    {
        $u = User::find($id);
        if ($u && ! $u->esDev()) {
            $u->update(['puede_productos' => ! $u->puede_productos]);
            $this->dispatch('guardado');
        }
    }

    /** Concede/revoca el permiso de gestionar PEDIDOS (avanzar/editar/envío). El Dev ya puede. */
    public function togglePuedePedidos(int $id): void
    {
        $u = User::find($id);
        if ($u && ! $u->esDev()) {
            $u->update(['puede_pedidos' => ! $u->puede_pedidos]);
            $this->dispatch('guardado');
        }
    }

    /** Concede/revoca el permiso de gestionar DEVOLUCIONES. El Dev ya puede siempre. */
    public function togglePuedeDevoluciones(int $id): void
    {
        $u = User::find($id);
        if ($u && ! $u->esDev()) {
            $u->update(['puede_devoluciones' => ! $u->puede_devoluciones]);
            $this->dispatch('guardado');
        }
    }

    public function render()
    {
        // Orden por rol (dev → ceo → vendedor) y luego nombre. En PHP para no
        // depender de FIELD() (MySQL) y que los tests en SQLite también pasen.
        $prioridad = ['dev' => 0, 'ceo' => 1, 'vendedor' => 2];
        $personal = User::orderBy('name')->get()
            ->sortBy(fn ($u) => [$prioridad[$u->rol] ?? 9, $u->name])
            ->values();

        return view('livewire.gestion-personal', [
            'personal' => $personal,
            'roles'    => User::ROLES,
            'miId'     => Auth::guard('staff')->id(),
        ]);
    }
}

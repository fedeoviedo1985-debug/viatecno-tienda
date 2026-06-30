<?php

namespace App\Livewire;

use App\Models\Cliente;
use App\Models\Rma;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

// Portón de acceso web (Dev): la empresa habilita/deshabilita a mano qué
// cliente puede loguearse. Por defecto todos los clientes cargados en Tango
// quedan habilitados; acá se apaga a uno puntual si corresponde.
// El flag que se toca es 'autorizado_web' (el re-seed NO lo pisa).
class GestionClientes extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    #[Url(except: '')]
    public string $filtro = '';   // '', 'habilitados', 'deshabilitados', 'sin_vendedor'

    // --- Reasignar cartera (Dev) ---
    public string $reOrigen = '';
    public string $reDestino = '';

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function updatingFiltro(): void
    {
        $this->resetPage();
    }

    /** Habilita/deshabilita el acceso web de un cliente (SOLO Dev). */
    public function toggleAcceso(int $id): void
    {
        // Bloquear/habilitar un cliente es acción de admin: solo Dev.
        abort_unless(Auth::guard('staff')->user()?->puedeEditarAdmin(), 403);

        $c = Cliente::find($id);
        if ($c) {
            $c->update(['autorizado_web' => ! $c->autorizado_web]);
            $this->dispatch('guardado');
        }
    }

    /**
     * Habilita/ajusta la CUENTA CORRIENTE de un cliente (SOLO Dev): $dias en {30,60,90}
     * la habilita con ese tope; 0/otro la apaga. Apagada por defecto para todos.
     */
    public function setCuentaCorriente(int $id, $dias): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeEditarAdmin(), 403);

        $c = Cliente::find($id);
        if (! $c) {
            return;
        }
        $dias = (int) $dias;
        if (in_array($dias, [30, 60, 90], true)) {
            $c->update(['cc_habilitada' => true, 'cc_dias_max' => $dias]);
        } else {
            $c->update(['cc_habilitada' => false, 'cc_dias_max' => null]);
        }
        $this->dispatch('guardado');
    }

    /**
     * Resetea la clave del cliente que la olvidó: la vuelve a la inicial (su CUIT) y
     * lo fuerza a cambiarla en el próximo ingreso. Lo puede hacer el VENDEDOR del
     * cliente (soporte a su cartera) o Dev/CEO. NO da acceso a la clave actual: es un
     * reset a fábrica.
     */
    public function resetearClave(int $id): void
    {
        $user = Auth::guard('staff')->user();
        $c = Cliente::find($id);
        if (! $c) {
            return;
        }
        // Aislamiento: el vendedor solo resetea SUS clientes; Dev/CEO, cualquiera.
        abort_unless($user && ($user->veTodo() || $c->cod_vended === $user->cod_vended), 403);

        $c->forceFill([
            'password'           => $c->cuit,   // vuelve al CUIT (el cast 'hashed' lo encripta)
            'debe_cambiar_clave' => true,
        ])->save();

        $this->dispatch('clave-reseteada');
    }

    /**
     * Reasigna TODA la cartera de un vendedor (cod_vended origen) a otro vendedor activo
     * (Dev). Marca cod_vended_fijado para que el sync de Tango no lo revierta, y arrastra
     * los RMA existentes de esos clientes (los pedidos siguen la cartera por relación).
     */
    public function reasignarCartera(): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeEditarAdmin(), 403);

        $origen = trim($this->reOrigen);
        $destino = trim($this->reDestino);
        if ($origen === '' || $destino === '' || $origen === $destino) {
            $this->addError('reDestino', 'Elegí un vendedor de origen y uno de destino distintos.');
            return;
        }
        // El destino tiene que ser un vendedor ACTIVO.
        if (! User::where('rol', 'vendedor')->where('activo', true)->where('cod_vended', $destino)->exists()) {
            $this->addError('reDestino', 'El destino tiene que ser un vendedor activo.');
            return;
        }

        $cods = Cliente::where('cod_vended', $origen)->pluck('cod_client');
        $n = Cliente::where('cod_vended', $origen)
            ->update(['cod_vended' => $destino, 'cod_vended_fijado' => true]);
        // Los RMA guardan su propio cod_vended (snapshot) → reasignarlos también.
        Rma::whereIn('cod_client', $cods)->update(['cod_vended' => $destino]);

        $this->reset(['reOrigen', 'reDestino']);
        $this->dispatch('guardado');
        session()->flash('reasignados', "Se reasignaron {$n} cliente(s) al vendedor {$destino}.");
    }

    public function render()
    {
        $user = Auth::guard('staff')->user();

        // Vendedores (para reasignar) y cuáles tienen cartera asignada hoy.
        $vendedores = User::where('rol', 'vendedor')->whereNotNull('cod_vended')->orderBy('name')->get();
        $vendedoresActivos = $vendedores->where('activo', true)->values();
        $codsActivos = $vendedoresActivos->pluck('cod_vended')->all();
        $codsEnUso = Cliente::query()->whereNotNull('cod_vended')
            ->selectRaw('cod_vended, COUNT(*) as c')->groupBy('cod_vended')->pluck('c', 'cod_vended');

        $q = Cliente::query()->orderBy('razon_social');

        // Aislamiento: el vendedor solo ve SUS clientes.
        if ($user && ! $user->veTodo()) {
            $q->where('cod_vended', $user->cod_vended);
        }

        $busqueda = trim($this->busqueda);
        if ($busqueda !== '') {
            $digitos = preg_replace('/\D/', '', $busqueda);
            $q->where(function ($sub) use ($busqueda, $digitos) {
                $sub->where('razon_social', 'like', "%{$busqueda}%")
                    ->orWhere('cod_client', 'like', "%{$busqueda}%")
                    ->orWhere('localidad', 'like', "%{$busqueda}%");
                if ($digitos !== '') {
                    $sub->orWhere('cuit', 'like', "%{$digitos}%");
                }
            });
        }

        match ($this->filtro) {
            'habilitados'    => $q->where('autorizado_web', true),
            'deshabilitados' => $q->where('autorizado_web', false),
            // Huérfanos: sin vendedor o con un cod_vended que ya no es de un vendedor activo.
            'sin_vendedor'   => $q->where(fn ($w) => $w->whereNull('cod_vended')
                ->orWhereNotIn('cod_vended', $codsActivos ?: ['__none__'])),
            default          => null,
        };

        // Contadores también acotados al alcance del usuario (el vendedor no ve totales globales).
        $base = Cliente::query();
        if ($user && ! $user->veTodo()) {
            $base->where('cod_vended', $user->cod_vended);
        }

        return view('livewire.gestion-clientes', [
            'clientes'          => $q->paginate(25),
            'totalActivos'      => (clone $base)->where('autorizado_web', true)->count(),
            'totalInactivos'    => (clone $base)->where('autorizado_web', false)->count(),
            'puedeEditar'       => (bool) $user?->puedeEditarAdmin(),
            'vendedoresActivos' => $vendedoresActivos,
            'codsEnUso'         => $codsEnUso,
            'codsActivos'       => $codsActivos,
        ]);
    }
}

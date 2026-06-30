<?php

namespace App\Livewire;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Venta;
use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

// Panel del vendedor (guard staff). El vendedor ve SOLO su cartera (cod_vended);
// Dev/CEO ven TODO (cod_vended = null). Datos reales de Tango (tabla ventas/GVA12).
// NO muestra comisiones (van en el módulo blindado de E3).
class VendedorPanel extends Component
{
    #[Url(as: 'q', except: '')]
    public string $busqueda = '';

    #[Url(except: '')]
    public string $filtroEstado = '';   // '', activo, tibio, dormido

    public int $pagina = 1;

    public const POR_PAGINA = 25;

    // #[Locked]: solo se setea desde verCliente() (que valida la cartera). Sin esto, un
    // vendedor podía reescribir $clienteSel desde el navegador y ver la ficha de un
    // cliente fuera de su cartera (salteando la validación de verCliente).
    /** Cliente abierto en la ficha (cod_client), o null. */
    #[Locked]
    public ?string $clienteSel = null;

    /** Despliegan la lista COMPLETA de cada bloque (si no, top 12). */
    public bool $verDeudores = false;

    public bool $verDeudoresUsd = false;

    public bool $verAcreedores = false;

    public bool $verAcreedoresUsd = false;

    /** Abre la ficha de un cliente (valida que esté en el alcance del usuario). */
    public function verCliente(string $cod): void
    {
        $cod = trim($cod);
        $user = Auth::guard('staff')->user();

        // Defensa en profundidad: el vendedor solo abre clientes de SU cartera.
        if ($user && ! $user->veTodo()) {
            $esSuyo = Venta::where('cod_client', $cod)->where('cod_vended', $user->cod_vended)->exists()
                || Cliente::where('cod_client', $cod)->where('cod_vended', $user->cod_vended)->exists();
            abort_unless($esSuyo, 403);
        }

        $this->clienteSel = $cod;
    }

    public function cerrarCliente(): void
    {
        $this->clienteSel = null;
    }

    public function updatingBusqueda(): void
    {
        $this->pagina = 1;
    }

    public function updatingFiltroEstado(): void
    {
        $this->pagina = 1;
    }

    public function irPagina(int $p): void
    {
        $this->pagina = max(1, $p);
    }

    /** cod_vended a analizar: el propio si es vendedor; null (todos) si ve todo. */
    private function alcance(): ?string
    {
        $u = Auth::guard('staff')->user();
        return ($u && ! $u->veTodo()) ? $u->cod_vended : null;
    }

    public function render()
    {
        $cod = $this->alcance();

        $comparativa = AnalisisVentas::mesActualVsAnterior($cod);
        $cartera = AnalisisVentas::cartera($cod);

        $inicioMes = Carbon::today()->startOfMonth();

        // Métricas de cartera.
        $stats = [
            'clientes' => $cartera->count(),
            'activos'  => $cartera->where('estado', 'activo')->count(),
            'tibios'   => $cartera->where('estado', 'tibio')->count(),
            'dormidos' => $cartera->where('estado', 'dormido')->count(),
            'compraron_mes' => $cartera->filter(fn ($c) => $c->ultima && $c->ultima->gte($inicioMes))->count(),
        ];

        // Top compradores (histórico) y dormidos más valiosos (para reactivar).
        // Traemos 20 (se muestran 5 y se expanden en el panel sin ir al server).
        $top = $cartera->sortByDesc('total')->take(20)->values();
        $reactivar = $cartera->where('estado', 'dormido')->sortByDesc('total')->take(5)->values();

        // Tabla: cartera filtrada + paginada (en memoria, es colección calculada).
        $filtrada = $cartera
            ->when($this->filtroEstado !== '', fn ($c) => $c->where('estado', $this->filtroEstado))
            ->when(trim($this->busqueda) !== '', function ($c) {
                $b = mb_strtolower(trim($this->busqueda));
                return $c->filter(fn ($x) => str_contains(mb_strtolower($x->razon_social), $b)
                    || str_contains(mb_strtolower($x->cod_client), $b)
                    || str_contains(mb_strtolower($x->localidad), $b));
            })
            ->values();

        $totalFiltrada = $filtrada->count();
        $paginas = max(1, (int) ceil($totalFiltrada / self::POR_PAGINA));
        $this->pagina = min($this->pagina, $paginas);
        $pagina = $filtrada->forPage($this->pagina, self::POR_PAGINA)->values();

        // Ficha de cliente (pedidos web + historial de compras de Tango).
        $ficha = null;
        if ($this->clienteSel !== null) {
            $codCli = $this->clienteSel;
            $ficha = [
                'cod'       => $codCli,
                'cliente'   => Cliente::where('cod_client', $codCli)->first(),
                'pedidos'   => Pedido::where('cod_client', $codCli)->withCount('lineas')->latest()->get(),
                'historial' => Venta::where('cod_client', $codCli)
                    ->orderByDesc('fecha_emis')->limit(100)->get(),
                'historial_total' => Venta::where('cod_client', $codCli)->count(),
                'habituales' => \App\Support\Habituales::de($codCli, 8),
            ];
        }

        return view('livewire.vendedor-panel', [
            'comparativa'   => $comparativa,
            'stats'         => $stats,
            'top'           => $top,
            'reactivar'     => $reactivar,
            'cartera'       => $pagina,
            'totalFiltrada' => $totalFiltrada,
            'paginas'       => $paginas,
            'esVendedor'    => (bool) Auth::guard('staff')->user()?->esVendedor(),
            'ficha'         => $ficha,
            'estados'       => Pedido::ESTADOS,
            'evolucion'     => AnalisisVentas::porMes($cod, 12),
            'deudores'      => \App\Support\CuentaCorriente::deudores($cod, 'ARS'),
            'deudoresUsd'   => \App\Support\CuentaCorriente::deudores($cod, 'USD'),
            'acreedores'    => \App\Support\CuentaCorriente::acreedores($cod, 'ARS'),
            'acreedoresUsd' => \App\Support\CuentaCorriente::acreedores($cod, 'USD'),
        ]);
    }
}

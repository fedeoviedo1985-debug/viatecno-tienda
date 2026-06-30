<?php

namespace App\Livewire;

use App\Models\CcMovimiento;
use App\Models\Cliente;
use App\Models\Venta;
use App\Support\CuentaCorriente;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

// Resumen de cuenta corriente de un cliente. El CLIENTE ve la suya (guard web);
// el VENDEDOR las de SUS clientes; Dev/CEO cualquiera (guard staff). Movimientos en
// orden DESCENDENTE (lo más reciente arriba), paginados, con descarga del comprobante.
class VistaCuentaCorriente extends Component
{
    use WithPagination;

    // #[Locked]: estas NO se pueden cambiar desde el navegador. Sin esto, un cliente
    // podía reescribir $cod (propiedad pública) a OTRO nº de cliente y leer su cuenta
    // corriente. Se fijan en mount() según la sesión y quedan congeladas. ($empresa SÍ
    // es un filtro que el usuario cambia, pero solo filtra SU propia cuenta.)
    #[Locked]
    public string $cod = '';
    #[Locked]
    public string $razon = '';
    public string $empresa = 'marcas';
    #[Locked]
    public string $rutaComprobante = 'comprobante.cliente';

    private const POR_PAGINA = 30;

    public function mount(?string $cod = null): void
    {
        $web = Auth::guard('web')->user();
        $staff = Auth::guard('staff')->user();

        if ($web && ! $cod) {
            // Cliente: su propia cuenta.
            $this->cod = $web->cod_client;
            $this->razon = $web->razon_social;
            $this->rutaComprobante = 'comprobante.cliente';
        } elseif ($staff && $cod) {
            // Staff: vendedor solo sus clientes; Dev/CEO cualquiera.
            $cli = Cliente::where('cod_client', $cod)->first();
            abort_unless(
                $staff->veTodo() || ($cli && $cli->cod_vended === $staff->cod_vended),
                403
            );
            $this->cod = $cod;
            $this->razon = $cli?->razon_social ?? ('Cliente ' . $cod);
            $this->rutaComprobante = 'gestion.comprobante.pdf';
        } else {
            abort(403);
        }
    }

    public function updatedEmpresa(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        // de() calcula el saldo corrido en orden ASCENDENTE (necesario). El saldo
        // actual es el del último movimiento.
        $todos = CuentaCorriente::de($this->cod, $this->empresa);
        $saldo = $todos->isNotEmpty() ? $todos->last()->saldo : 0;

        // Comprobante descargable: matchea cada movimiento con su Venta por
        // (empresa, t_comp, n_comp) en UNA sola query. Si no hay venta (ej. recibos),
        // no se ofrece descarga.
        $ventas = Venta::where('cod_client', $this->cod)
            ->whereIn('empresa', $todos->pluck('empresa')->unique()->all() ?: ['__none__'])
            ->get(['id', 'empresa', 't_comp', 'n_comp'])
            ->keyBy(fn ($v) => $v->empresa . '|' . $v->t_comp . '|' . $v->n_comp);

        $todos->each(function ($m) use ($ventas) {
            $m->venta_id = optional($ventas->get($m->empresa . '|' . $m->t_comp . '|' . $m->n_comp))->id;
        });

        // Mostrar DESCENDENTE (lo más reciente arriba) y paginar de a 30.
        $desc = $todos->reverse()->values();
        $page = $this->getPage();
        $movs = new LengthAwarePaginator(
            $desc->forPage($page, self::POR_PAGINA)->values(),
            $desc->count(),
            self::POR_PAGINA,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        );

        return view('livewire.vista-cuenta-corriente', [
            'movs'      => $movs,
            'saldo'     => $saldo,
            'moneda'    => CuentaCorriente::moneda($this->cod),
            'empresas'  => CcMovimiento::where('cod_client', $this->cod)->distinct()->pluck('empresa'),
            'estados'   => CcMovimiento::ESTADOS,
        ]);
    }
}

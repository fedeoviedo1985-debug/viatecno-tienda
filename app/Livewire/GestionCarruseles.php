<?php

namespace App\Livewire;

use App\Models\Ajuste;
use App\Models\Producto;
use App\Support\Ajustes;
use App\Support\Carruseles;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// Panel de carruseles de la home (Dev y CEO). Activa/desactiva cada carrusel,
// ajusta sus criterios (ventana de "nuevos", origen del ranking) y permite asignar
// productos a mano (Destacado / Nuevo / Oferta + precio de oferta). Guarda en la
// tabla de ajustes (grupo 'carruseles'); lo lee App\Support\Carruseles.
class GestionCarruseles extends Component
{
    public bool $nuevosActivo = true;
    public bool $futurosActivo = true;
    public bool $destacadosActivo = true;
    public bool $ofertasActivo = true;
    public bool $masPedidosActivo = true;
    public int $nuevosDias = 90;
    public string $masPedidosOrigen = 'ambos';

    /** Buscador de la asignación manual. */
    public string $busca = '';

    private function puede(): bool
    {
        return (bool) Auth::guard('staff')->user()?->veTodo();
    }

    public function mount(): void
    {
        abort_unless($this->puede(), 403);
        $this->nuevosActivo     = Carruseles::activo('nuevos');
        $this->futurosActivo    = Carruseles::activo('futuros');
        $this->destacadosActivo = Carruseles::activo('destacados');
        $this->ofertasActivo    = Carruseles::activo('ofertas');
        $this->masPedidosActivo = Carruseles::activo('mas_pedidos');
        $this->nuevosDias       = Carruseles::nuevosDias();
        $this->masPedidosOrigen = Carruseles::masPedidosOrigen();
    }

    private function set(string $clave, string $valor, string $tipo, string $etiqueta): void
    {
        Ajuste::updateOrCreate(
            ['clave' => $clave],
            ['valor' => $valor, 'tipo' => $tipo, 'grupo' => 'carruseles', 'etiqueta' => $etiqueta, 'orden' => 0]
        );
    }

    public function guardar(): void
    {
        abort_unless($this->puede(), 403);
        $this->validate(['nuevosDias' => 'integer|min:1|max:3650', 'masPedidosOrigen' => 'in:web,tango,ambos']);

        $this->set('carrusel_nuevos_activo', $this->nuevosActivo ? '1' : '0', 'bool', 'Nuevos ingresos');
        $this->set('carrusel_futuros_activo', $this->futurosActivo ? '1' : '0', 'bool', 'Ingresos futuros');
        $this->set('carrusel_destacados_activo', $this->destacadosActivo ? '1' : '0', 'bool', 'Destacados');
        $this->set('carrusel_ofertas_activo', $this->ofertasActivo ? '1' : '0', 'bool', 'Ofertas');
        $this->set('carrusel_mas_pedidos_activo', $this->masPedidosActivo ? '1' : '0', 'bool', 'Los más pedidos');
        $this->set('carrusel_nuevos_dias', (string) $this->nuevosDias, 'text', 'Ventana nuevos (días)');
        $this->set('carrusel_mas_pedidos_origen', $this->masPedidosOrigen, 'text', 'Origen ranking');

        Ajustes::olvidar();
        $this->dispatch('guardado');
    }

    /** Asignación manual: alterna un flag (destacado/nuevo/oferta) de un producto. */
    public function toggleFlag(int $id, string $flag): void
    {
        abort_unless($this->puede(), 403);
        if (! in_array($flag, ['destacado', 'nuevo', 'oferta'], true)) {
            return;
        }
        $p = Producto::find($id);
        if ($p) {
            $p->update([$flag => ! $p->$flag]);
        }
    }

    /** Carga/limpia el precio de oferta (USD) de un producto. */
    public function setPrecioOferta(int $id, $valor): void
    {
        abort_unless($this->puede(), 403);
        $p = Producto::find($id);
        if (! $p) {
            return;
        }
        $v = is_numeric($valor) && (float) $valor > 0 ? round((float) $valor, 4) : null;
        // El precio de oferta DEBE ser menor al normal; si no, no es una oferta real
        // (enOferta lo ignoraría y quedaría un dato muerto que confunde al operador).
        if ($v !== null && $v >= (float) $p->precio_usd) {
            $this->addError('precioOferta', "El precio de oferta debe ser menor al normal ({$p->precio_usd} USD).");
            return;
        }
        $p->update(['precio_oferta_usd' => $v]);
    }

    public function render()
    {
        $productos = collect();
        $b = trim($this->busca);
        if (mb_strlen($b) >= 2) {
            $productos = Producto::where('activo', true)
                ->where(fn ($q) => $q->where('descripcion', 'like', "%{$b}%")->orWhere('codigo', 'like', "%{$b}%"))
                ->orderBy('descripcion')
                ->limit(40)
                ->get();
        }

        return view('livewire.gestion-carruseles', [
            'productos' => $productos,
            'nuevosReales' => Producto::publicable()
                ->whereNotNull('ingresado_at')
                ->where('ingresado_at', '>=', now()->subDays($this->nuevosDias)->toDateString())
                ->count(),
        ]);
    }
}

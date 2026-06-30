<?php

namespace App\Livewire;

use App\Models\Cliente;
use App\Models\Rma;
use App\Models\RmaLinea;
use App\Models\Venta;
use App\Support\AvisoRma;
use App\Support\Devoluciones;
use App\Support\Imagen;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

// Devoluciones del cliente (RMA v2). El cliente elige UNA de sus facturas reales,
// marca los artículos a devolver con cantidad/motivo/preferencia, adjunta fotos y
// envía. Todas las barreras anti-abuso viven en App\Support\Devoluciones.
class ClienteRmas extends Component
{
    use WithFileUploads;

    public bool $form = false;
    public ?int $ventaId = null;
    /** cod_articu => ['on'=>bool, 'cant'=>float, 'cat'=>string, 'texto'=>string, 'resol'=>string] */
    public array $sel = [];
    public array $fotos = [];

    private function cli(): Cliente
    {
        return Auth::guard('web')->user();
    }

    public function abrir(): void
    {
        $this->reset(['ventaId', 'sel', 'fotos']);
        $this->resetErrorBag();
        $this->form = true;
    }

    public function cancelar(): void
    {
        $this->reset(['form', 'ventaId', 'sel', 'fotos']);
        $this->resetErrorBag();
    }

    /** Facturas del cliente elegibles (con renglones, dentro del plazo más largo). */
    private function facturas()
    {
        $tope = now()->subDays(max(Devoluciones::plazoError(), Devoluciones::plazoGarantia()))->startOfDay();

        return Venta::where('cod_client', $this->cli()->cod_client)
            ->whereNotIn('t_comp', ['N/C', 'REC'])
            ->whereDate('fecha_emis', '>=', $tope)
            ->orderByDesc('fecha_emis')
            ->limit(60)
            ->get()
            ->filter(fn (Venta $v) => $v->renglones()->isNotEmpty())
            ->values();
    }

    public function elegir(int $ventaId): void
    {
        $v = Venta::where('cod_client', $this->cli()->cod_client)->find($ventaId);
        if (! $v) {
            return;
        }
        $this->ventaId = $v->id;
        $this->resetErrorBag();
        $this->sel = [];
        foreach ($v->renglones() as $r) {
            $reclamable = Devoluciones::cantidadReclamable($v->empresa, $v->t_comp, $v->n_comp, $r->cod_articu, (float) $r->cantidad);
            $this->sel[$r->cod_articu] = [
                'on'    => false,
                'cant'  => $reclamable > 0 ? min(1, $reclamable) : 0,
                'cat'   => 'falla',
                'texto' => '',
                'resol' => 'nota_credito',
            ];
        }
    }

    public function volverAFacturas(): void
    {
        $this->reset(['ventaId', 'sel', 'fotos']);
        $this->resetErrorBag();
    }

    /** El cliente cancela una solicitud propia que abrió por error. Solo si está "solicitada". */
    public function cancelarSolicitud(int $rmaId): void
    {
        $rma = Rma::where('cliente_id', $this->cli()->id)->find($rmaId);
        if ($rma && $rma->estado === 'solicitada') {
            $rma->update(['estado' => 'cancelada', 'resuelto_at' => now()]);
            $this->dispatch('rma-enviado');   // refresca la lista
        }
    }

    public function solicitar(): void
    {
        $cli = $this->cli();

        if (! Devoluciones::activo()) {
            $this->addError('form', 'Las devoluciones están deshabilitadas por el momento.');
            return;
        }
        if (Devoluciones::alcanzoLimite($cli->id)) {
            $this->addError('form', 'Tenés demasiadas solicitudes abiertas. Esperá a que resolvamos las anteriores.');
            return;
        }

        $factura = Venta::where('cod_client', $cli->cod_client)->find($this->ventaId);
        if (! $factura) {
            $this->addError('form', 'Elegí una factura.');
            return;
        }

        $marcados = collect($this->sel)->filter(fn ($d) => ! empty($d['on']));
        if ($marcados->isEmpty()) {
            $this->addError('form', 'Marcá al menos un artículo para devolver.');
            return;
        }

        // Renglones reales de la factura, indexados por código.
        $reng = [];
        foreach ($factura->renglones() as $r) {
            $reng[$r->cod_articu] = $r;
        }

        $lineas = [];
        $requiereFoto = false;
        foreach ($marcados as $cod => $d) {
            $r = $reng[$cod] ?? null;
            if (! $r) {
                $this->addError('form', 'Hay un artículo que no pertenece a esa factura.');
                return;
            }
            if (! Devoluciones::esRetornable($r->descripcion)) {
                $this->addError("sel.$cod.on", 'Este producto no admite devolución.');
                return;
            }

            $cant = round((float) ($d['cant'] ?? 0), 2);
            $reclamable = Devoluciones::cantidadReclamable($factura->empresa, $factura->t_comp, $factura->n_comp, $cod, (float) $r->cantidad);
            if ($cant <= 0 || $cant > $reclamable) {
                $this->addError("sel.$cod.cant", "Cantidad inválida (máximo {$reclamable}).");
                return;
            }

            $cat = $d['cat'] ?? 'otro';
            if (! array_key_exists($cat, RmaLinea::MOTIVOS)) {
                $this->addError("sel.$cod.cat", 'Elegí un motivo.');
                return;
            }

            $texto = trim($d['texto'] ?? '');
            if (mb_strlen($texto) < 5) {
                $this->addError("sel.$cod.texto", 'Contanos brevemente qué pasó.');
                return;
            }

            $resol = $d['resol'] ?? 'nota_credito';
            if (! array_key_exists($resol, RmaLinea::RESOLUCIONES)) {
                $this->addError("sel.$cod.resol", 'Elegí qué preferís.');
                return;
            }

            if (! Devoluciones::dentroDePlazo($factura->fecha_emis, $cat)) {
                $dias = Devoluciones::plazoParaMotivo($cat);
                $this->addError("sel.$cod.cat", "Esta factura está fuera del plazo de {$dias} días para ese motivo.");
                return;
            }

            if (Devoluciones::requiereFoto($cat)) {
                $requiereFoto = true;
            }

            $lineas[] = [
                'cod_articu'      => $cod,
                'descripcion'     => $r->descripcion,
                'cantidad'        => $cant,
                'cant_facturada'  => (float) $r->cantidad,
                'motivo_cat'      => $cat,
                'motivo_texto'    => $texto,
                'resolucion_pref' => $resol,
            ];
        }

        if ($requiereFoto && count($this->fotos) === 0) {
            $this->addError('fotos', 'Subí al menos una foto del producto fallado o dañado.');
            return;
        }
        $this->validate(['fotos.*' => ['image', 'max:6144']]);

        $rma = DB::transaction(function () use ($cli, $factura, $lineas) {
            // El número se deriva del id autoincremental (único garantizado, sin
            // race) en vez de max(id)+1. Se crea con numero null y se setea al tener id.
            $rma = Rma::create([
                'cliente_id'    => $cli->id,
                'cod_client'    => $cli->cod_client,
                'razon_social'  => $cli->razon_social,
                'cod_vended'    => $cli->cod_vended,
                'empresa'       => $factura->empresa,
                't_comp'        => $factura->t_comp,
                'n_comp'        => $factura->n_comp,
                'fecha_factura' => $factura->fecha_emis,
                'estado'        => 'solicitada',
            ]);

            $rma->numero = 'R-' . str_pad((string) $rma->id, 5, '0', STR_PAD_LEFT);
            $rutas = [];
            foreach ($this->fotos as $i => $f) {
                $rutas[] = Imagen::guardarRma($f, $rma->numero, $i);
            }
            $rma->fotos = $rutas ?: null;
            $rma->save();

            foreach ($lineas as $l) {
                $rma->lineas()->create($l);
            }

            return $rma;
        });

        // Aviso al staff (fuera de la transacción; tolerante a fallos, no rompe el alta).
        AvisoRma::nueva($rma->load('lineas'));

        $this->cancelar();
        $this->dispatch('rma-enviado');
    }

    public function render()
    {
        $cli = $this->cli();

        $factura = $this->ventaId ? Venta::find($this->ventaId) : null;
        $renglones = [];
        if ($factura) {
            foreach ($factura->renglones() as $r) {
                $renglones[] = [
                    'cod'        => $r->cod_articu,
                    'desc'       => $r->descripcion,
                    'cantidad'   => (float) $r->cantidad,
                    'reclamable' => Devoluciones::cantidadReclamable($factura->empresa, $factura->t_comp, $factura->n_comp, $r->cod_articu, (float) $r->cantidad),
                    'retornable' => Devoluciones::esRetornable($r->descripcion),
                ];
            }
        }

        return view('livewire.cliente-rmas', [
            'rmas'          => Rma::where('cliente_id', $cli->id)->with('lineas')->latest()->get(),
            'activo'        => Devoluciones::activo(),
            'limite'        => Devoluciones::alcanzoLimite($cli->id),
            'facturas'      => ($this->form && ! $this->ventaId) ? $this->facturas() : collect(),
            'factura'       => $factura,
            'renglones'     => $renglones,
            'motivos'       => RmaLinea::MOTIVOS,
            'resoluciones'  => RmaLinea::RESOLUCIONES,
            'plazoError'    => Devoluciones::plazoError(),
            'plazoGarantia' => Devoluciones::plazoGarantia(),
        ]);
    }
}

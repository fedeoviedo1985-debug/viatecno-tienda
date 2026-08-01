<?php

namespace App\Livewire;

use App\Models\Cupon;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * FASE F · Pieza 3 — Editar el pedido y armar el split Marcas/Tecnocel.
 *
 * Mientras el pedido está editable() (en_espera/en_armado y NO subido a Tango), el
 * staff puede: cambiar cantidades, agregar/quitar renglones, y repartir cada renglón
 * entre CON factura (Marcas) y SIN factura (Tecnocel). Subtotales en vivo por base.
 * NO escribe a Tango (eso es Pieza 4/5); solo deja el pedido listo para subir.
 *
 * Gateo: solo Dev (puedeEditarAdmin), igual que avanzar el estado. El switch
 * Marcas/Tecnocel es decisión del staff (el cliente no lo ve).
 */
class GestionPedidoEditar extends Component
{
    // OJO: NO guardar el modelo Eloquent como propiedad pública. Una propiedad
    // pública de modelo se rehidrata en cada request y rompe las actualizaciones
    // en vivo (wire:model.live) en el navegador. Guardamos solo el id y consultamos.
    public int $pedidoId;

    /** Filas editables: ['id'=>?int, 'codigo','descripcion','color','cantidad','marcas','precio']. */
    public array $lineas = [];

    /**
     * Modo de IVA en la parte Tecnocel (decisión de Lucas 2026-06-16):
     * '' = igual que Marcas (no quitar) | '21' | '10.5' | 'custom' (otro % arreglado).
     */
    public string $ivaQuitado = '';

    /** % de quita cuando el modo es 'custom' (lo que se haya arreglado con el cliente). */
    public string $ivaCustom = '';

    /** Texto para buscar un producto a agregar. */
    public string $buscar = '';

    public function mount(Pedido $pedido): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeGestionarPedidos(), 403);
        abort_unless($pedido->editable(), 403, 'Este pedido ya no se puede editar.');

        $this->pedidoId = $pedido->id;
        // Reconstruye el modo del select desde el valor guardado: presets conocidos
        // (21 / 10.5) seleccionan su opción; cualquier otro valor no-nulo = 'custom'.
        if ($pedido->iva_quitado === null) {
            $this->ivaQuitado = '';
        } else {
            $valor = rtrim(rtrim((string) $pedido->iva_quitado, '0'), '.');
            if (in_array($valor, ['21', '10.5'], true)) {
                $this->ivaQuitado = $valor;
            } else {
                $this->ivaQuitado = 'custom';
                $this->ivaCustom = $valor;
            }
        }
        $this->cargarLineas();
    }

    /** El pedido, consultado fresco (memoizado por request). */
    #[Computed]
    public function pedido(): Pedido
    {
        return Pedido::findOrFail($this->pedidoId);
    }

    private function cargarLineas(): void
    {
        $this->lineas = $this->pedido->lineas()->orderBy('id')->get()->map(fn ($l) => [
            'id'          => $l->id,
            'codigo'      => $l->codigo,
            'variante'    => $l->variante,
            'descripcion' => $l->descripcion,
            'color'       => $l->color,
            'cantidad'    => $l->cantidad,
            'marcas'      => $l->unidadesMarcas(),   // default seguro: todo Marcas
            'precio'      => (int) $l->precio_pesos,
            'precio_usd'  => $l->precio_usd,         // se persiste y se manda a Tango
        ])->all();
    }

    public function updated($name): void
    {
        if (str_starts_with($name, 'lineas.')) {
            $this->clamp();
        }
    }

    /** Mantiene cantidades válidas: cantidad ≥ 0 y 0 ≤ marcas ≤ cantidad. */
    private function clamp(): void
    {
        foreach ($this->lineas as $i => $l) {
            $cant = max(0, (int) $l['cantidad']);
            $this->lineas[$i]['cantidad'] = $cant;
            $this->lineas[$i]['marcas'] = max(0, min((int) $l['marcas'], $cant));
        }
    }

    public function todoMarcas(int $i): void
    {
        if (isset($this->lineas[$i])) {
            $this->lineas[$i]['marcas'] = (int) $this->lineas[$i]['cantidad'];
        }
    }

    public function todoTecnocel(int $i): void
    {
        if (isset($this->lineas[$i])) {
            $this->lineas[$i]['marcas'] = 0;
        }
    }

    public function quitar(int $i): void
    {
        unset($this->lineas[$i]);
        $this->lineas = array_values($this->lineas);
    }

    /** Productos que matchean la búsqueda y todavía no están en el pedido. */
    #[Computed]
    public function resultados()
    {
        $q = trim($this->buscar);
        if (mb_strlen($q) < 2) {
            return collect();
        }
        $yaEstan = array_column($this->lineas, 'codigo');

        return Producto::query()
            ->where('activo', true)
            ->where(fn ($w) => $w->where('codigo', 'like', "%{$q}%")
                ->orWhere('descripcion', 'like', "%{$q}%")
                ->orWhere('nombre_comercial', 'like', "%{$q}%"))
            ->whereNotIn('codigo', $yaEstan)
            ->orderBy('descripcion')
            ->limit(8)
            ->get();
    }

    /** Agrega un renglón nuevo con el precio congelado al dólar del pedido. */
    public function agregar(string $codigo): void
    {
        $p = Producto::where('codigo', $codigo)->first();
        if (! $p || in_array($codigo, array_column($this->lineas, 'codigo'), true)) {
            return;
        }

        $this->lineas[] = [
            'id'          => null,
            'codigo'      => $p->codigo,
            'variante'    => '',
            'descripcion' => $p->descripcion,
            'color'       => $p->color,
            'cantidad'    => 1,
            'marcas'      => 1,
            'precio'      => $p->precioPesos($this->pedido->dolar),
            'precio_usd'  => $p->precioVigenteUsd(),
        ];
        $this->buscar = '';
        unset($this->resultados);
    }

    /**
     * % de IVA a quitar EFECTIVO, resolviendo el modo del select.
     * null = igual que Marcas (no quitar). 'custom' usa el valor tipeado.
     */
    private function ivaEfectivo(): ?float
    {
        if ($this->ivaQuitado === '') {
            return null;
        }
        $valor = $this->ivaQuitado === 'custom' ? $this->ivaCustom : $this->ivaQuitado;
        $pct = is_numeric($valor) ? (float) $valor : 0.0;

        return $pct > 0 ? $pct : null;
    }

    /** Precio unitario efectivo en Tecnocel (neto de IVA si se eligió quitarlo). */
    private function precioTecnocelUnit(int $precio): int
    {
        $iva = $this->ivaEfectivo();
        if ($iva && $iva > 0) {
            return (int) round($precio / (1 + $iva / 100));
        }

        return $precio;
    }

    private function tecnocelDe(array $l): int
    {
        return max(0, (int) $l['cantidad'] - (int) $l['marcas']);
    }

    public function guardar()
    {
        abort_unless(Auth::guard('staff')->user()?->puedeGestionarPedidos(), 403);
        abort_unless($this->pedido->editable(), 403);
        $this->clamp();

        // Descartamos renglones en 0 y validamos que quede al menos uno.
        $filas = array_values(array_filter($this->lineas, fn ($l) => (int) $l['cantidad'] > 0));
        if ($filas === []) {
            $this->addError('lineas', 'El pedido debe tener al menos un renglón con cantidad.');

            return null;
        }

        DB::transaction(function () use ($filas) {
            $idsConservados = array_filter(array_column($filas, 'id'));
            $this->pedido->lineas()->whereNotIn('id', $idsConservados)->delete();

            $total = 0;
            $unidades = 0;
            foreach ($filas as $l) {
                $cant = (int) $l['cantidad'];
                $marcas = (int) $l['marcas'];
                $tecnocel = $this->tecnocelDe($l);
                $precio = (int) $l['precio'];
                $subtotal = $marcas * $precio + $tecnocel * $this->precioTecnocelUnit($precio);

                $datos = [
                    'codigo'        => $l['codigo'],
                    'variante'      => $l['variante'] ?? '',
                    'descripcion'   => $l['descripcion'],
                    'color'         => $l['color'],
                    'cantidad'      => $cant,
                    'cant_marcas'   => $marcas,
                    'cant_tecnocel' => $tecnocel,
                    'precio_usd'    => $l['precio_usd'] ?? null,   // no perder el USD que se manda a Tango
                    'precio_pesos'  => $precio,
                    'subtotal'      => $subtotal,
                ];

                if ($l['id']) {
                    $this->pedido->lineas()->whereKey($l['id'])->update($datos);
                } else {
                    $this->pedido->lineas()->create($datos);
                }

                $total += $subtotal;
                $unidades += $cant;
            }

            // Cupón: se RE-EVALÚA contra el nuevo subtotal (decisión Lucas 2026-06-19).
            // Si el pedido bajó del monto mínimo del cupón, se quita y se devuelve el uso;
            // si sigue aplicando y es %, se recalcula el descuento sobre el nuevo total.
            // (No re-chequeamos usos_max: este pedido ya tiene tomado su uso.)
            $cuponCodigo = $this->pedido->cupon_codigo;
            $descuento   = (int) $this->pedido->descuento;
            $descPct     = (float) $this->pedido->descuento_porcentaje;

            if ($cuponCodigo) {
                $cupon = Cupon::buscar($cuponCodigo);
                if ($cupon && $total >= (int) $cupon->monto_minimo) {
                    $descPct   = (float) $cupon->porcentaje;
                    $descuento = $descPct > 0 ? (int) round($total * $descPct / 100) : 0;
                } else {
                    if ($cupon && $cupon->usos > 0) {
                        $cupon->decrement('usos');
                    }
                    $cuponCodigo = null;
                    $descuento   = 0;
                    $descPct     = 0.0;
                }
            }

            $this->pedido->update([
                'total'                => max(0, $total - $descuento),
                'unidades'             => $unidades,
                'iva_quitado'          => $this->ivaEfectivo(),
                'cupon_codigo'         => $cuponCodigo,
                'descuento'            => $descuento,
                'descuento_porcentaje' => $descPct,
            ]);
        });

        session()->flash('ok', "Pedido {$this->pedido->numero} actualizado.");

        return $this->redirectRoute('gestion.pedidos', navigate: true);
    }

    public function render()
    {
        $totalMarcas = 0;
        $totalTecnocel = 0;
        $unidades = 0;
        foreach ($this->lineas as $l) {
            $marcas = (int) $l['marcas'];
            $tecnocel = $this->tecnocelDe($l);
            $totalMarcas += $marcas * (int) $l['precio'];
            $totalTecnocel += $tecnocel * $this->precioTecnocelUnit((int) $l['precio']);
            $unidades += (int) $l['cantidad'];
        }

        $destino = $totalTecnocel === 0 ? 'marcas'
            : ($totalMarcas === 0 ? 'tecnocel' : 'split');

        return view('livewire.gestion-pedido-editar', [
            'pedido'        => $this->pedido,
            'totalMarcas'   => $totalMarcas,
            'totalTecnocel' => $totalTecnocel,
            'unidades'      => $unidades,
            'destino'       => $destino,
            'ivaPct'        => $this->ivaEfectivo(),   // % efectivo para el subtotal por línea
        ]);
    }
}

<?php

namespace App\Livewire;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Support\Tango\ContextoTango;
use App\Support\Tango\PedidoTangoSql;
use App\Support\Tango\SubidorTango;
use App\Support\Tango\TangoBridge;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * FASE F · Pieza 4 — Vista previa de la subida del pedido a Tango.
 *
 * Muestra el SQL EXACTO (GVA21 + GVA03) que se insertaría, por base, usando el
 * generador puro (Pieza 2). NO escribe nada: es solo-lectura/visualización.
 *
 * CLAVE (corregido 2026-06-16): el contexto del encabezado (vendedor, transporte y
 * sobre todo el TALONARIO, que depende de la categoría de IVA del cliente) se resuelve
 * EN VIVO desde GVA14 con el MISMO TangoBridge::contextoCliente que usa la escritura
 * real (Pieza 5). Antes la preview usaba defaults hardcodeados (RI -> talonario 1) y
 * podía mostrar un talonario distinto del que terminaba escribiendo => uno aprobaba
 * una cosa y se escribía otra. Ahora preview y escritura leen la misma fuente.
 *
 * Si GVA14 no se puede leer (Tango caído / cliente ausente), el contexto se marca
 * PROVISIONAL y la vista lo avisa; la escritura real igual re-lee GVA14, así que un
 * provisional nunca termina en un INSERT silenciosamente equivocado.
 *
 * El NRO_PEDIDO se muestra como etiqueta porque lo asigna Tango al ejecutar
 * (MAX(GVA21,GVA55)+1 por base). Gateo: solo Dev.
 */
class PreviewSubidaTango extends Component
{
    public int $pedidoId;

    /** Resultado de la subida (ok/mensaje), o null si no se intentó. */
    public ?array $resultado = null;

    /**
     * Contexto del cliente leído EN VIVO de GVA14, por base.
     * ['marcas' => ['cod_vended'=>.., 'cod_transp'=>.., 'id_categoria_iva'=>..], ...]
     */
    public array $ctxPorBase = [];

    /** Bases donde NO se pudo leer GVA14 en vivo -> preview provisional para esa base. */
    public array $basesSinLectura = [];

    /** Token del número placeholder (espacio + 13 ceros) que reemplazamos en el display. */
    private const NRO_PLACEHOLDER = 0;

    public function mount(Pedido $pedido, TangoBridge $bridge): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeEditarAdmin(), 403);
        $this->pedidoId = $pedido->id;
        $pedido->loadMissing('lineas');
        $this->resolverContextos($bridge, $pedido);
    }

    /** Lee GVA14 en vivo por cada base destino; guarda el contexto o marca la base como sin-lectura. */
    private function resolverContextos(TangoBridge $bridge, Pedido $pedido): void
    {
        foreach (PedidoTangoSql::basesDe($pedido) as $base) {
            $ctx = $bridge->contextoCliente($base, (string) $pedido->cod_client);
            if ($ctx) {
                $this->ctxPorBase[$base] = [
                    'cod_vended'       => $ctx->codVended,
                    'cod_transp'       => $ctx->codTransp,
                    'id_categoria_iva' => $ctx->idCategoriaIva,
                ];
            } else {
                $this->basesSinLectura[] = $base;
            }
        }
    }

    /** Ejecuta la subida real a Tango (gateada por config). Solo Dev. */
    public function subir(SubidorTango $subidor): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeEditarAdmin(), 403);
        $this->resultado = $subidor->subir($this->pedido);
        unset($this->pedido);   // refrescar el estado (candado/números)
    }

    /**
     * En producción la web NO escribe a Tango (vive en el VPS). El staff "solicita"
     * la subida y el AGENTE LAN la levanta y la escribe. Solo Dev.
     */
    public function solicitar(): void
    {
        abort_unless(Auth::guard('staff')->user()?->puedeEditarAdmin(), 403);
        $this->pedido->solicitarSubidaTango();
        $this->resultado = ['ok' => true, 'mensaje' => 'Pedido marcado para subir a Tango. Lo sube el agente en el próximo ciclo.'];
        unset($this->pedido);
    }

    #[Computed]
    public function pedido(): Pedido
    {
        return Pedido::with('lineas')->findOrFail($this->pedidoId);
    }

    /**
     * Contexto para una base: el leído en vivo de GVA14 si se pudo; si no, uno
     * PROVISIONAL (cod_vended sincronizado, categoría IVA = RI por defecto) que la
     * vista marca como tal.
     */
    private function contextoDe(string $base): ContextoTango
    {
        if ($d = ($this->ctxPorBase[$base] ?? null)) {
            return new ContextoTango(
                codVended: (string) $d['cod_vended'],
                codTransp: ((string) $d['cod_transp']) ?: '0',
                idCategoriaIva: (int) $d['id_categoria_iva'],
            );
        }

        $cli = Cliente::where('cod_client', $this->pedido->cod_client)->first();

        return new ContextoTango(
            codVended: (string) ($cli->cod_vended ?? ''),
            codTransp: '0',
            idCategoriaIva: 1,
        );
    }

    public function render()
    {
        $pedido = $this->pedido;
        $nroLabel = '‹Nº que asigna Tango al subir›';

        $bloques = [];
        foreach (PedidoTangoSql::basesDe($pedido) as $base) {
            $ctx = $this->contextoDe($base);
            $r = PedidoTangoSql::paraBase($pedido, $base, $ctx, self::NRO_PLACEHOLDER);
            if (! $r) {
                continue;
            }
            // En el SQL mostrado, reemplazamos el número placeholder por una etiqueta clara.
            $sqlDisplay = str_replace(PedidoTangoSql::formatearNro(self::NRO_PLACEHOLDER), $nroLabel, $r->sql());

            $bloques[] = [
                'etiqueta'     => $base === 'marcas' ? 'MARCAS (con factura)' : 'TECNOCEL (sin factura)',
                'db'           => $r->db,
                'renglones'    => $r->renglones,
                'total'        => $r->total,
                'sql'          => $sqlDisplay,
                'advertencias' => $r->advertencias,
                'cod_vended'   => $ctx->codVended ?: '—',
                'cod_transp'   => $ctx->codTransp,
                'talonario'    => PedidoTangoSql::talonario($base, $ctx->idCategoriaIva),
                'vivo'         => ! in_array($base, $this->basesSinLectura, true),
            ];
        }

        $vendedores = array_values(array_unique(array_filter(
            array_map(fn ($b) => $b['cod_vended'], $bloques),
            fn ($v) => $v !== '—',
        )));

        return view('livewire.preview-subida-tango', [
            'pedido'              => $pedido,
            'bloques'             => $bloques,
            'destino'             => $pedido->destino(),
            'codVended'           => $vendedores ? implode(' / ', $vendedores) : '—',
            'escrituraHabilitada' => SubidorTango::habilitado(),
            'subido'              => $pedido->subidoATango(),
            'solicitado'          => $pedido->solicitadoSubidaTango(),
            'hayProvisional'      => $this->basesSinLectura !== [],
        ]);
    }
}

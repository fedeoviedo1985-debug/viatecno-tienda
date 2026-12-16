<?php

namespace App\Models;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pedido extends Model
{
    use SoftDeletes;   // "Eliminar" (solo basura, Dev) = soft-delete recuperable.

    protected $fillable = [
        'numero', 'cliente_id', 'cod_client', 'razon_social', 'localidad', 'dolar',
        'total', 'unidades', 'estado', 'metodo_pago', 'nota', 'armado_inicio_at', 'armado_fin_at',
        'envio_metodo', 'envio_costo', 'dni', 'envio_direccion', 'envio_cp',
        'mp_preference_id', 'mp_init_point', 'mp_payment_id', 'mp_status',
        'finalizado_at', 'stock_liberado_at', 'condiciones_aceptadas_at', 'condiciones_version',
        'guia', 'transporte', 'guia_foto', 'enviado_at', 'recibido_at', 'recibido_por',
        'cancelado_at', 'cancelado_motivo', 'cancelado_por', 'pagado_at', 'pagado_por', 'reajustado_at',
        'cancelacion_solicitada_at', 'cancelacion_solicitada_motivo',
        'pago_notificado_at', 'pago_comprobante', 'pago_referencia', 'retencion_comprobantes',
        'cupon_codigo', 'descuento', 'descuento_porcentaje', 'envio_gratis',
        'iva_quitado', 'subido_tango_at', 'tango_nro_marcas', 'tango_nro_tecnocel', 'tango_solicitado_at',
    ];

    protected function casts(): array
    {
        return [
            'dolar' => 'integer', 'total' => 'integer', 'unidades' => 'integer',
            'envio_costo' => 'integer',
            'armado_inicio_at' => 'datetime', 'armado_fin_at' => 'datetime',
            'finalizado_at' => 'datetime', 'stock_liberado_at' => 'datetime',
            'condiciones_aceptadas_at' => 'datetime',
            'enviado_at' => 'datetime', 'recibido_at' => 'datetime',
            'cancelado_at' => 'datetime', 'pagado_at' => 'datetime', 'reajustado_at' => 'datetime',
            'cancelacion_solicitada_at' => 'datetime',
            'pago_notificado_at' => 'datetime',
            'retencion_comprobantes' => 'array',
            'iva_quitado' => 'decimal:2', 'descuento_porcentaje' => 'decimal:2',
            'subido_tango_at' => 'datetime', 'tango_solicitado_at' => 'datetime',
        ];
    }

    // Estados en los que el pedido todavía se puede editar: hasta "Listo" inclusive
    // (decisión de Lucas 2026-06-18). Una vez ENVIADO o subido a Tango, queda bloqueado
    // → si hace falta un cambio después, se hace un pedido NUEVO (no se toca Tango).
    public const EDITABLES = ['en_espera', 'en_armado', 'en_chequeo', 'listo'];

    /** Horas que el precio congelado queda GARANTIZADO desde la confirmación / último reajuste. */
    public const HORAS_VIGENCIA = 48;

    /**
     * Métodos de pago del checkout (CLIENTES.md). `cuenta_corriente` solo se ofrece a los
     * clientes que el staff habilitó (cliente->cc_habilitada) con su tope de días.
     */
    public const METODOS_PAGO = [
        'transferencia'    => 'Transferencia bancaria',
        'efectivo'         => 'Efectivo',
        'cheque'           => 'Cheque / e-cheq',
        'mercadopago'      => 'Mercado Pago',
        'cuenta_corriente' => 'Cuenta corriente',
    ];

    public function metodoPagoLabel(): string
    {
        return self::METODOS_PAGO[$this->metodo_pago] ?? ($this->metodo_pago ?: '—');
    }

    /** ¿Se puede editar (agregar/quitar líneas, dividir)? Solo antes de subir a Tango. */
    public function editable(): bool
    {
        return $this->subido_tango_at === null && ! $this->cancelado()
            && in_array($this->estado, self::EDITABLES, true);
    }

    /** ¿Ya se subió a Tango? (candado) */
    public function subidoATango(): bool
    {
        return $this->subido_tango_at !== null;
    }

    /** ¿Está cancelado? Estado lógico aparte del flujo: conserva el `estado` real. */
    public function cancelado(): bool
    {
        return $this->cancelado_at !== null;
    }

    // Estados en los que el CLIENTE puede SOLICITAR la cancelación (ya en armado, antes
    // de enviarse). En `en_espera` cancela directo; una vez `enviado` ya es devolución.
    public const SOLICITABLES = ['en_armado', 'en_chequeo', 'listo'];

    /** ¿El cliente ya pidió cancelar este pedido (y sigue pendiente de resolver)? */
    public function cancelacionSolicitada(): bool
    {
        return $this->cancelacion_solicitada_at !== null;
    }

    /** ¿El cliente puede SOLICITAR la cancelación? (en armado, sin enviar/cancelar ni ya pedida). */
    public function puedeSolicitarCancelacion(): bool
    {
        return ! $this->cancelado() && ! $this->cancelacionSolicitada()
            && in_array($this->estado, self::SOLICITABLES, true);
    }

    /**
     * El cliente SOLICITA cancelar (NO cancela: deja la marca para que el staff decida).
     * Devuelve true si quedó registrada.
     */
    public function solicitarCancelacion(?string $motivo = null): bool
    {
        if (! $this->puedeSolicitarCancelacion()) {
            return false;
        }
        $this->update([
            'cancelacion_solicitada_at'     => now(),
            'cancelacion_solicitada_motivo' => $motivo && trim($motivo) !== '' ? mb_substr(trim($motivo), 0, 255) : null,
        ]);

        return true;
    }

    /** El staff RECHAZA la solicitud de cancelación: el pedido sigue su curso normal. */
    public function rechazarSolicitudCancelacion(): void
    {
        if ($this->cancelacionSolicitada()) {
            $this->update(['cancelacion_solicitada_at' => null, 'cancelacion_solicitada_motivo' => null]);
        }
    }

    /** ¿El pago ya entró? (lo marca el staff a mano). Cimiento de la vigencia de 48 hs. */
    public function pagado(): bool
    {
        return $this->pagado_at !== null;
    }

    /** Marca/desmarca el pago. $por = rol del staff que lo registró. */
    public function marcarPagado(bool $pagado, ?string $por = null): void
    {
        $this->update([
            'pagado_at'  => $pagado ? now() : null,
            'pagado_por' => $pagado ? $por : null,
        ]);
    }

    /** Retenciones que el cliente declaró al notificar el pago (agente de retención). */
    public function retenciones(): HasMany
    {
        return $this->hasMany(Retencion::class);
    }

    /** ¿El cliente notificó el pago? (queda pendiente de que el staff lo confirme). */
    public function pagoNotificado(): bool
    {
        return $this->pago_notificado_at !== null;
    }

    /** Suma de las retenciones declaradas (pesos). */
    public function totalRetenciones(): int
    {
        return (int) $this->retenciones->sum('monto');
    }

    /** Neto que el cliente declara haber pagado = total − retenciones. */
    public function netoConRetenciones(): int
    {
        return max(0, (int) $this->total - $this->totalRetenciones());
    }

    /** ¿Ya se le reajustó el precio por variación del dólar? */
    public function reajustado(): bool
    {
        return $this->reajustado_at !== null;
    }

    /** ¿El staff ya finalizó el pedido (lo dejó "Listo para abonar")? Arranca el reloj de 48 hs. */
    public function finalizado(): bool
    {
        return $this->finalizado_at !== null;
    }

    /**
     * Hasta cuándo está GARANTIZADO el precio (y reservado el stock).
     * - Con RESERVAS activas: 48 hs desde que quedó "Listo para abonar" (la demora del staff
     *   NO cuenta). Si todavía no está listo, el reloj no arrancó → no vence (fecha lejana).
     * - Sin reservas (modo anterior): 48 hs desde la confirmación o el último reajuste.
     */
    public function vigenciaVence(): \Illuminate\Support\Carbon
    {
        if (\App\Support\Reservas::activo()) {
            if ($this->finalizado_at === null) {
                return now()->addYears(10);   // el reloj no arrancó
            }
            return $this->finalizado_at->copy()->addHours(self::HORAS_VIGENCIA);
        }

        return ($this->reajustado_at ?? $this->created_at)->copy()->addHours(self::HORAS_VIGENCIA);
    }

    /**
     * ¿El pedido está por vencer? (reservas activas, ya finalizado, impago/sin notificar,
     * sin cancelar ni subir a Tango, y quedan ≤ $horas de garantía). Para el recordatorio
     * al cliente "te quedan X horas".
     */
    public function porVencer(int $horas = 12): bool
    {
        if (! \App\Support\Reservas::activo() || ! $this->finalizado() || $this->pagado()
            || $this->pagoNotificado() || $this->cancelado() || $this->subidoATango()) {
            return false;
        }
        $restan = now()->diffInHours($this->vigenciaVence(), false);

        return $restan > 0 && $restan <= $horas;
    }

    /**
     * Suelta el hold de stock del pedido (al cancelar o al subir a Tango): Tango ya tiene el
     * stock real, la web solo libera lo reservado. Idempotente (una sola vez, `stock_liberado_at`)
     * y robusto ante cambios del flag: actúa según las líneas que reservaron (codigo_stock).
     */
    public function liberarStock(): void
    {
        if ($this->stock_liberado_at !== null) {
            return;
        }
        $this->loadMissing('lineas');
        $hubo = false;
        foreach ($this->lineas as $l) {
            if ($l->codigo_stock) {
                Producto::where('codigo', $l->codigo_stock)->first()?->liberar((int) $l->cantidad);
                $hubo = true;
            }
        }
        if ($hubo) {
            $this->update(['stock_liberado_at' => now()]);
        }
    }

    /** ¿El precio sigue sujeto a reajuste? Sin pagar, sin cancelar, sin subir a Tango y editable. */
    public function sujetoAReajuste(): bool
    {
        return ! $this->pagado() && ! $this->cancelado() && $this->subido_tango_at === null
            && in_array($this->estado, self::EDITABLES, true);
    }

    /**
     * Reajusta los precios al nuevo dólar (el USD congelado queda intacto; los pesos se
     * recomputan). Recalcula el split Marcas/Tecnocel, el cupón % y el total, y reinicia la
     * ventana de 48 hs. Devuelve false si alguna línea no tiene precio_usd (no se toca nada).
     */
    public function reajustarADolar(int $nuevoDolar): bool
    {
        $this->loadMissing('lineas');
        if ($this->lineas->isEmpty() || $this->lineas->contains(fn ($l) => (float) $l->precio_usd <= 0)) {
            return false;   // sin USD de referencia (>0) no se reajusta con seguridad
        }

        foreach ($this->lineas as $l) {
            $l->precio_pesos = (int) round((float) $l->precio_usd * $nuevoDolar);
            $l->subtotal = $l->precio_pesos * (int) $l->cantidad;
            $l->save();
        }

        $iva = $this->iva_quitado !== null ? (float) $this->iva_quitado : null;
        $bruto = $this->lineas->sum(fn ($l) => $l->subtotalMarcas())
            + $this->lineas->sum(fn ($l) => $l->subtotalTecnocel($iva));

        // Cupón: si es %, se recalcula sobre el nuevo bruto; si es monto fijo, se conserva.
        $descuento = (float) $this->descuento_porcentaje > 0
            ? (int) round($bruto * (float) $this->descuento_porcentaje / 100)
            : (int) $this->descuento;

        $this->update([
            'dolar'         => $nuevoDolar,
            'total'         => max(0, $bruto - $descuento),
            'descuento'     => $descuento,
            'reajustado_at' => now(),
        ]);

        return true;
    }

    /**
     * Cancela el pedido dejando rastro (motivo + quién/cuándo). NO toca Tango: si el
     * pedido ya se subió, hay que anularlo a mano en el ERP (la web solo lo refleja).
     * Devuelve el uso del cupón consumido para no "quemarlo" por un pedido caído.
     * Idempotente: no re-cancela. $por = dev|cliente|vendedor.
     */
    public function cancelar(string $por, ?string $motivo = null): bool
    {
        if ($this->cancelado()) {
            return false;
        }

        $this->update([
            'cancelado_at'     => now(),
            'cancelado_motivo' => $motivo ? mb_substr(trim($motivo), 0, 255) : null,
            'cancelado_por'    => $por,
        ]);

        if ($this->cupon_codigo) {
            $cupon = Cupon::buscar($this->cupon_codigo);
            if ($cupon && $cupon->usos > 0) {
                $cupon->decrement('usos');
            }
        }

        // Suelta la reserva de stock: el pedido cayó, las unidades vuelven a estar disponibles.
        $this->liberarStock();

        return true;
    }

    // ---- Mitad B del puente (escritura vía AGENTE LAN) ----

    /** Columna del nº de Tango para una base. */
    private static function colNroTango(string $base): string
    {
        return $base === 'marcas' ? 'tango_nro_marcas' : 'tango_nro_tecnocel';
    }

    /** El staff marca el pedido para que el agente LAN lo suba a Tango. */
    public function solicitarSubidaTango(): void
    {
        if (! $this->subidoATango()) {
            $this->update(['tango_solicitado_at' => now()]);
        }
    }

    public function solicitadoSubidaTango(): bool
    {
        return $this->tango_solicitado_at !== null && ! $this->subidoATango();
    }

    /** Pedidos que el agente debe subir: solicitados y todavía sin candado. */
    public function scopePendientesDeTango($q)
    {
        return $q->whereNotNull('tango_solicitado_at')->whereNull('subido_tango_at');
    }

    /** Pedidos NUEVOS: recién hechos por el cliente, sin que el staff los haya tocado. */
    public function scopeNuevos($q)
    {
        return $q->where('estado', 'en_espera')->whereNull('cancelado_at');
    }

    /** Pedidos vigentes (no cancelados). */
    public function scopeVigentes($q)
    {
        return $q->whereNull('cancelado_at');
    }

    /** Acota al alcance del staff: Dev/CEO ven todo; el vendedor, solo sus clientes. */
    public function scopeDelStaff($q, ?User $staff)
    {
        if (! $staff || $staff->veTodo()) {
            return $q;
        }

        return $q->whereHas('cliente', fn ($c) => $c->where('cod_vended', $staff->cod_vended));
    }

    /**
     * Persiste el nº que asignó Tango a una base (lo reporta el agente). Idempotente:
     * no pisa un nº ya guardado. Pone el candado cuando todas las bases del split
     * (según el destino) ya tienen número.
     */
    public function registrarNumeroTango(string $base, string $nro): void
    {
        $this->loadMissing('lineas');

        // La base reportada debe pertenecer al split de ESTE pedido; si no, se ignora
        // (evita guardar un nº fantasma en una columna que esa base no debía recibir).
        $bases = \App\Support\Tango\PedidoTangoSql::basesDe($this);
        if (! in_array($base, $bases, true)) {
            return;
        }

        $col = self::colNroTango($base);
        if (! $this->$col) {
            $this->update([$col => $nro]);
        }

        $completo = collect($bases)->every(fn ($b) => (bool) $this->{self::colNroTango($b)});
        if ($completo && ! $this->subido_tango_at) {
            $this->update(['subido_tango_at' => now()]);
            // Ya está en Tango (descontó el stock real): la web suelta su hold de reserva.
            $this->liberarStock();
        }
    }

    /** Datos del pedido que el agente LAN necesita para escribirlo en Tango. */
    public function paraAgente(): array
    {
        $this->loadMissing('lineas');

        return [
            'id'                   => $this->id,
            'numero'               => $this->numero,
            'cod_client'           => $this->cod_client,
            'razon_social'         => $this->razon_social,
            'dolar'                => (int) $this->dolar,
            'iva_quitado'          => $this->iva_quitado,
            'descuento_porcentaje' => $this->descuento_porcentaje,
            'cupon_codigo'         => $this->cupon_codigo,
            // nº ya escritos (idempotencia ante reintentos / split parcial)
            'tango_nro_marcas'     => $this->tango_nro_marcas,
            'tango_nro_tecnocel'   => $this->tango_nro_tecnocel,
            'lineas'               => $this->lineas->map(fn ($l) => [
                'codigo'        => $l->codigo,
                'descripcion'   => $l->descripcion,
                'rubro'         => $l->rubro,
                'cantidad'      => (int) $l->cantidad,
                'cant_marcas'   => (int) $l->cant_marcas,
                'cant_tecnocel' => (int) $l->cant_tecnocel,
                'precio_usd'    => $l->precio_usd,
                'precio_pesos'  => (int) $l->precio_pesos,
                'subtotal'      => (int) $l->subtotal,
            ])->all(),
        ];
    }

    public function unidadesMarcas(): int
    {
        return (int) $this->lineas->sum(fn ($l) => $l->unidadesMarcas());
    }

    public function unidadesTecnocel(): int
    {
        return (int) $this->lineas->sum(fn ($l) => $l->unidadesTecnocel());
    }

    /** Total de la parte CON factura (Marcas), en pesos. */
    public function totalMarcas(): int
    {
        return (int) $this->lineas->sum(fn ($l) => $l->subtotalMarcas());
    }

    /** Total de la parte SIN factura (Tecnocel), aplicando el neto de IVA si corresponde. */
    public function totalTecnocel(): int
    {
        $iva = $this->iva_quitado !== null ? (float) $this->iva_quitado : null;
        return (int) $this->lineas->sum(fn ($l) => $l->subtotalTecnocel($iva));
    }

    /** A qué base(s) va: 'marcas' | 'tecnocel' | 'split'. */
    public function destino(): string
    {
        $m = $this->unidadesMarcas();
        $t = $this->unidadesTecnocel();
        if ($t === 0) {
            return 'marcas';
        }
        return $m === 0 ? 'tecnocel' : 'split';
    }

    /** URL de la foto de la guía (o null). */
    public function fotoGuiaUrl(): ?string
    {
        return $this->guia_foto ? route('archivo.guia', $this->id) : null;
    }

    /** Confirma la recepción del pedido enviado: pasa a "recibido". $por = cliente|vendedor|dev. */
    public function confirmarRecepcion(string $por): bool
    {
        if ($this->estado !== 'enviado' || $this->cancelado()) {
            return false;
        }
        $this->update(['estado' => 'recibido', 'recibido_at' => now(), 'recibido_por' => $por]);
        return true;
    }

    /** Estados en ORDEN. El cliente los ve; solo Dev los avanza. */
    public const ESTADOS = [
        'en_espera'  => 'En espera',
        'en_armado'  => 'En proceso de armado',
        'en_chequeo' => 'En proceso de revisión',
        'listo'      => 'Finalizado, listo para abonar',
        'enviado'    => 'Enviado',
        'recibido'   => 'Recibido',
    ];

    protected static function booted(): void
    {
        // Factura electrónica: al pasar a PAGADO (webhook de MP o marcado a mano en el panel)
        // se deja la factura pendiente; `arca:emitir` pide el CAE. Nunca rompe el cobro.
        static::updated(function (Pedido $pedido) {
            if ($pedido->wasChanged('pagado_at') && $pedido->pagado_at && ! $pedido->getOriginal('pagado_at')) {
                try {
                    \App\Support\Arca\Facturador::crearParaPedido($pedido);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('ARCA: no se pudo crear la factura del pedido', [
                        'pedido' => $pedido->numero, 'error' => $e->getMessage(),
                    ]);
                }
            }
        });
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class);
    }

    /** Factura B vigente (del entorno configurado), si existe. */
    public function factura(): ?Factura
    {
        return $this->facturas->where('entorno', config('arca.entorno'))->where('tipo_cbte', Factura::FACTURA_B)->first();
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(PedidoLinea::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function estadoLabel(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** Clave del estado siguiente en el flujo, o null si ya está finalizado. */
    public function estadoSiguiente(): ?string
    {
        $claves = array_keys(self::ESTADOS);
        $i = array_search($this->estado, $claves, true);
        return ($i === false || $i >= count($claves) - 1) ? null : $claves[$i + 1];
    }

    /**
     * Próximo número correlativo P-00001 (la web es el maestro; el alta en Tango es Fase F).
     * OJO: usa withTrashed() — un pedido ELIMINADO (soft-delete) sigue ocupando su `numero`
     * en el índice unique, así que NO hay que reusar su id, o el alta del próximo pedido
     * chocaría con el unique y reventaría la confirmación del cliente (500).
     */
    public static function proximoNumero(): string
    {
        $ultimo = self::withTrashed()->max('id');
        return 'P-' . str_pad((string) (($ultimo ?? 0) + 1), 5, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Support\Tango;

use App\Models\Pedido;

/**
 * FASE F · Pieza 2 — Generador dry-run del INSERT de un pedido a Tango.
 *
 * Arma el SQL EXACTO del encabezado (GVA21) + renglones (GVA03) para una base,
 * SIN ejecutar nada. La ejecución real (Pieza 5) va aparte y queda detrás del OK
 * del preview.
 *
 * Defaults: replican la lógica PROBADA del portal viejo (V52, `guardar_excel_a_bd.php`),
 * validada contra el esquema ACTUAL de Tango (relevado 2026-06-16):
 *   - ID_GVA21 e ID_GVA03 son IDENTITY  -> NO se insertan (los asigna SQL Server).
 *   - GVA03.ROW_VERSION es timestamp     -> NO se inserta (lo asigna SQL Server).
 *   - Casi todas las columnas son nullable con DEFAULT en la base -> solo seteamos
 *     las columnas de negocio; el resto toma su default.
 *
 * Diferencias deliberadas vs V52 (señaladas a Federico, se confirman en el preview):
 *   - ES_PEDIDO_WEB = 1 y WEB_ORDER_ID = id del pedido web (el V52 los dejaba en 0):
 *     trazabilidad real del origen web. Verificar que NO altere triggers antes de
 *     la primera ejecución real.
 *   - USUARIO_INGRESO = 'WEB', TERMINAL_INGRESO = 'TIENDA-WEB' (el V52 dejó "ADRIAN"/"PRUEBA",
 *     restos de su entorno de dev).
 *   - Fechas en formato ISO 'Ymd' (inequívoco en SQL Server) en vez del 'y.m.d' ambiguo del V52.
 *
 * SPLIT: un pedido web puede ir 100% a una base o partirse renglón por renglón
 * (cant_marcas / cant_tecnocel). Este generador arma el SQL de UNA base; el orquestador
 * llama una vez por cada base con renglones > 0 (ver basesDe()).
 */
class PedidoTangoSql
{
    /** ID de base -> nombre real en SQL Server. */
    public const BASES = [
        'marcas'   => 'MARCAS_TECNOLOGIA_SRL',
        'tecnocel' => 'TECNOCEL',
    ];

    /** ESTADO=2 = pedido ingresado/pendiente (como el V52). */
    public const ESTADO = 2;

    /** Talonario de pedidos. */
    public const TALON_PED = 100;

    /** Largo del número sin la letra (la actualización de Tango lo llevó a 13). */
    private const LARGO_NRO = 13;

    /** Qué base(s) recibe(n) el pedido, según su split. */
    public static function basesDe(Pedido $pedido): array
    {
        return match ($pedido->destino()) {
            'marcas'   => ['marcas'],
            'tecnocel' => ['tecnocel'],
            default    => ['marcas', 'tecnocel'],
        };
    }

    /**
     * Genera el SQL del pedido para una base. Devuelve null si esa base no recibe
     * ningún renglón (todas las cantidades en 0).
     *
     * @param int $numero  Número correlativo CRUDO (entero) del nuevo pedido en esa base
     *                     (= MAX(GVA21, GVA55)+1, resuelto en vivo contra Tango por el orquestador).
     */
    public static function paraBase(Pedido $pedido, string $base, ContextoTango $ctx, int $numero): ?SqlPedidoTango
    {
        if (! isset(self::BASES[$base])) {
            throw new \InvalidArgumentException("Base de Tango desconocida: {$base}");
        }

        $esMarcas = $base === 'marcas';
        $ivaQuitado = $pedido->iva_quitado !== null ? (float) $pedido->iva_quitado : null;

        // Renglones que efectivamente van a esta base.
        $advertencias = [];
        $renglones = [];
        $nRenglon = 1;
        $total = 0;

        foreach ($pedido->lineas as $linea) {
            $unidades = $esMarcas ? $linea->unidadesMarcas() : $linea->unidadesTecnocel();
            if ($unidades <= 0) {
                continue;
            }
            $precio = $esMarcas ? $linea->precioMarcas() : $linea->precioTecnocel($ivaQuitado);

            $cod = (string) $linea->codigo;
            if (mb_strlen($cod) > 15) {
                $advertencias[] = "Código '{$cod}' supera los 15 caracteres de COD_ARTICU en Tango.";
            }

            $renglones[] = [
                'n'        => $nRenglon,
                'cod'      => $cod,
                'unidades' => $unidades,
                'precio'   => $precio,
            ];
            $total += $unidades * $precio;
            $nRenglon++;
        }

        if ($renglones === []) {
            return null;
        }

        // Descuento de cupón -> PORC_DESC en el encabezado (decisión de Lucas 2026-06-16).
        // TOTAL_PEDI se escribe YA con el descuento aplicado; los renglones van a precio
        // pleno (así funciona un descuento de encabezado en Tango).
        $porc = max(0.0, (float) ($pedido->descuento_porcentaje ?? 0));
        $totalNeto = (int) round($total * (1 - $porc / 100));
        if ($porc > 0) {
            $advertencias[] = "Descuento {$porc}% (cupón {$pedido->cupon_codigo}) -> se escribe PORC_DESC={$porc} en el encabezado y TOTAL_PEDI ya viene con el descuento. ⚠ VERIFICAR en la primera factura real que Tango NO lo descuente dos veces.";
        }

        $nroPedido = self::formatearNro($numero);
        $db = self::BASES[$base];

        $gva21 = self::sqlGva21($pedido, $base, $ctx, $nroPedido, $totalNeto, $db, $porc);
        $gva03 = array_map(
            fn (array $r) => self::sqlGva03($db, $nroPedido, $r),
            $renglones,
        );

        return new SqlPedidoTango(
            base: $base,
            db: $db,
            nroPedido: $nroPedido,
            total: $totalNeto,
            renglones: count($renglones),
            gva21: $gva21,
            gva03: $gva03,
            advertencias: $advertencias,
        );
    }

    /** Formatea el correlativo como Tango: espacio inicial (lugar de la letra) + 13 dígitos. */
    public static function formatearNro(int $numero): string
    {
        return ' ' . str_pad((string) $numero, self::LARGO_NRO, '0', STR_PAD_LEFT);
    }

    /** TALONARIO según la categoría de IVA del cliente (solo Marcas; Tecnocel siempre 1). */
    public static function talonario(string $base, int $idCategoriaIva): int
    {
        if ($base !== 'marcas') {
            return 1;
        }

        return match ($idCategoriaIva) {
            1       => 1,   // Responsable Inscripto -> factura A
            9       => 10,
            default => 4,
        };
    }

    private static function sqlGva21(
        Pedido $pedido,
        string $base,
        ContextoTango $ctx,
        string $nroPedido,
        int $total,
        string $db,
        float $porcDesc = 0.0,
    ): string {
        $hoy = now()->format('Ymd');
        $talonario = self::talonario($base, $ctx->idCategoriaIva);

        // columna => valor (escapado). Solo columnas de negocio; el resto toma su DEFAULT en la base.
        $cols = [
            'CIRCUITO'             => 1,
            'COD_CLIENT'           => self::q($pedido->cod_client),
            'COD_SUCURS'           => self::q('01'),
            'COD_TRANSP'           => self::q($ctx->codTransp),
            'COD_VENDED'           => self::q($ctx->codVended),
            'COMP_STK'             => 0,
            'COND_VTA'             => 1,
            'COTIZ'                => (int) $pedido->dolar,
            'ESTADO'               => self::ESTADO,
            'FECHA_ENTR'           => self::q($hoy),
            'FECHA_PEDI'           => self::q($hoy),
            'MON_CTE'              => 1,                       // pesos
            'N_LISTA'              => 1,
            'N_REMITO'             => self::q('000000000000'),
            'NRO_PEDIDO'           => self::q($nroPedido),
            'NRO_SUCURS'           => 0,
            'ORIGEN'               => self::q('T'),
            'PORC_DESC'            => $porcDesc,
            'REVISO_FAC'           => self::q('A'),
            'REVISO_PRE'           => self::q('A'),
            'REVISO_STK'           => self::q('A'),
            'TALONARIO'            => $talonario,
            'TALON_PED'            => self::TALON_PED,
            'TOTAL_PEDI'           => $total,
            'MOTIVO'               => self::q(''),
            'ID_ASIENTO_MODELO_GV' => 1,
            'TAL_PE_ORI'           => 0,
            'USUARIO_INGRESO'      => self::q('WEB'),
            'TERMINAL_INGRESO'     => self::q('TIENDA-WEB'),
            'ES_PEDIDO_WEB'        => 1,
            'WEB_ORDER_ID'         => (int) $pedido->id,
        ];

        if ($ctx->idDireccionEntrega !== null) {
            $cols['ID_DIRECCION_ENTREGA'] = (int) $ctx->idDireccionEntrega;
        }

        return self::insert("{$db}.dbo.GVA21", $cols);
    }

    private static function sqlGva03(string $db, string $nroPedido, array $r): string
    {
        $unidades = (int) $r['unidades'];
        $precio   = (int) $r['precio'];

        $cols = [
            'CAN_EQUI_V'                 => 1,
            'CANT_A_DES'                 => $unidades,
            'CANT_A_FAC'                 => $unidades,
            'CANT_PEDID'                 => $unidades,
            'CANT_PEN_D'                 => $unidades,
            'CANT_PEN_F'                 => $unidades,
            'COD_ARTICU'                 => self::q($r['cod']),
            'DESCUENTO'                  => 0,
            'N_RENGLON'                  => (int) $r['n'],
            'NRO_PEDIDO'                 => self::q($nroPedido),
            'PEN_REM_FC'                 => 0,
            'PEN_FAC_RE'                 => 0,
            'PRECIO'                     => $precio,
            'TALON_PED'                  => self::TALON_PED,
            'ID_MEDIDA_VENTAS'           => 4,
            'ID_MEDIDA_STOCK'            => 4,
            'UNIDAD_MEDIDA_SELECCIONADA' => self::q('P'),
            'RENGL_PADR'                 => 0,
            'PROMOCION'                  => 0,
            'PRECIO_ADICIONAL_KIT'       => 0,
            'KIT_COMPLETO'               => 0,
            'INSUMO_KIT_SEPARADO'        => 0,
            'PRECIO_LISTA'               => $precio,
            'PRECIO_BONIF'               => $precio,
            'DESCUENTO_PARAM'            => 0,
        ];

        return self::insert("{$db}.dbo.GVA03", $cols);
    }

    /** Arma un INSERT a partir de un mapa columna => valor (los valores ya vienen escapados/numéricos). */
    private static function insert(string $tabla, array $cols): string
    {
        $columnas = implode(', ', array_keys($cols));
        $valores  = implode(', ', array_values($cols));

        return "INSERT INTO {$tabla} ({$columnas}) VALUES ({$valores})";
    }

    /** Escapa un literal de texto para T-SQL (comilla simple duplicada) y lo encierra en comillas. */
    private static function q(string $v): string
    {
        return "'" . str_replace("'", "''", $v) . "'";
    }
}

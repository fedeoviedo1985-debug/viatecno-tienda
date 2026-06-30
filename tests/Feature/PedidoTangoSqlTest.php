<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\PedidoLinea;
use App\Support\Tango\ContextoTango;
use App\Support\Tango\PedidoTangoSql;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// FASE F · Pieza 2 — generador dry-run del INSERT a Tango (GVA21 + GVA03).
class PedidoTangoSqlTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function pedido(string $estado = 'en_armado'): Pedido
    {
        $cod = str_pad((string) (++$this->seq), 5, '0', STR_PAD_LEFT);
        $cli = Cliente::create(['cod_client' => $cod, 'razon_social' => 'CLIENTE', 'cuit' => '2000000000' . $this->seq,
            'cod_vended' => '02', 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);

        return Pedido::create([
            'numero' => 'P-' . $cod, 'cliente_id' => $cli->id, 'cod_client' => $cod, 'razon_social' => 'CLIENTE',
            'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => $estado,
        ]);
    }

    private function linea(Pedido $p, string $cod, int $cant, int $precio, ?int $marcas = null, int $tecnocel = 0): PedidoLinea
    {
        return $p->lineas()->create([
            'codigo' => $cod, 'descripcion' => 'ART', 'rubro' => 'CABLES',
            'cantidad' => $cant, 'cant_marcas' => $marcas ?? $cant, 'cant_tecnocel' => $tecnocel,
            'precio_usd' => 1, 'precio_pesos' => $precio, 'subtotal' => $cant * $precio,
        ]);
    }

    private function ctx(): ContextoTango
    {
        return new ContextoTango(codVended: '02', codTransp: '0', idCategoriaIva: 1);
    }

    public function test_formatea_el_numero_como_tango(): void
    {
        // Espacio inicial (lugar de la letra) + 13 dígitos.
        $this->assertSame(' 0000500004668', PedidoTangoSql::formatearNro(500004668));
        $this->assertSame(14, strlen(PedidoTangoSql::formatearNro(1)));
    }

    public function test_bases_segun_destino(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'A1', 10, 1000);                 // todo Marcas
        $p->load('lineas');
        $this->assertSame(['marcas'], PedidoTangoSql::basesDe($p));

        $p2 = $this->pedido();
        $this->linea($p2, 'A2', 10, 1000, marcas: 4, tecnocel: 6);
        $p2->load('lineas');
        $this->assertSame(['marcas', 'tecnocel'], PedidoTangoSql::basesDe($p2));
    }

    public function test_genera_encabezado_marcas(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'CAB01', 3, 1000);
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 500004668);

        $this->assertNotNull($r);
        $this->assertSame('marcas', $r->base);
        $this->assertSame('MARCAS_TECNOLOGIA_SRL', $r->db);
        $this->assertSame(' 0000500004668', $r->nroPedido);
        $this->assertSame(3000, $r->total);
        $this->assertSame(1, $r->renglones);

        // El encabezado va a GVA21 de Marcas, con los datos del pedido y trazabilidad web.
        $this->assertStringContainsString('INSERT INTO MARCAS_TECNOLOGIA_SRL.dbo.GVA21', $r->gva21);
        $this->assertStringContainsString("'{$p->cod_client}'", $r->gva21); // COD_CLIENT
        $this->assertStringContainsString("' 0000500004668'", $r->gva21); // NRO_PEDIDO
        $this->assertStringContainsString('ES_PEDIDO_WEB', $r->gva21);
        $this->assertStringContainsString('WEB_ORDER_ID', $r->gva21);
        $this->assertStringContainsString((string) $p->id, $r->gva21);    // WEB_ORDER_ID = id web
        $this->assertStringContainsString('TOTAL_PEDI', $r->gva21);
    }

    public function test_descuento_de_cupon_va_como_porc_desc_y_baja_el_total(): void
    {
        // Cupón 10% (decisión Lucas 2026-06-16: el descuento va como PORC_DESC en el encabezado).
        $p = $this->pedido();
        $p->update(['descuento_porcentaje' => 10, 'cupon_codigo' => 'VERANO10']);
        $this->linea($p, 'CAB01', 3, 1000);   // bruto 3000
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 500004668);

        $this->assertSame(2700, $r->total);                          // TOTAL_PEDI ya con el 10% aplicado
        $this->assertStringContainsString('PORC_DESC', $r->gva21);
        // El % se escribe en el encabezado y se avisa el riesgo a verificar en la 1ª factura real.
        $this->assertNotEmpty($r->advertencias);
        $this->assertStringContainsString('PORC_DESC=10', implode(' ', $r->advertencias));
        $this->assertStringContainsString('VERANO10', implode(' ', $r->advertencias));
    }

    public function test_sin_cupon_no_hay_descuento_ni_advertencia(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'CAB01', 3, 1000);
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 1);

        $this->assertSame(3000, $r->total);     // total pleno
        $this->assertSame([], $r->advertencias);
    }

    public function test_no_inserta_columnas_identity_ni_rowversion(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'CAB01', 1, 500);
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 1);

        // ID_GVA21 / ID_GVA03 son IDENTITY y ROW_VERSION es timestamp: nunca se insertan.
        $this->assertStringNotContainsString('ID_GVA21', $r->gva21);
        $this->assertStringNotContainsString('ID_GVA03', $r->gva03[0]);
        $this->assertStringNotContainsString('ROW_VERSION', $r->gva03[0]);
    }

    public function test_renglones_con_cantidades_y_precio(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'CAB01', 2, 1500);
        $this->linea($p, 'CAB02', 5, 800);
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 10);

        $this->assertSame(2, $r->renglones);
        $this->assertSame(2 * 1500 + 5 * 800, $r->total);

        // Primer renglón: N_RENGLON=1, código y cantidades.
        $this->assertStringContainsString('INSERT INTO MARCAS_TECNOLOGIA_SRL.dbo.GVA03', $r->gva03[0]);
        $this->assertStringContainsString("'CAB01'", $r->gva03[0]);
        $this->assertStringContainsString("'CAB02'", $r->gva03[1]);
    }

    public function test_split_arma_dos_pedidos_con_renglones_propios(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'CAB01', 10, 1000, marcas: 6, tecnocel: 4);  // se parte
        $this->linea($p, 'CAB02', 5, 500, marcas: 5, tecnocel: 0);    // solo Marcas
        $p->load('lineas');

        $marcas = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 100);
        $tecnocel = PedidoTangoSql::paraBase($p, 'tecnocel', $this->ctx(), 200);

        // Marcas: 2 renglones (6 y 5 unidades).
        $this->assertSame(2, $marcas->renglones);
        $this->assertSame(6 * 1000 + 5 * 500, $marcas->total);

        // Tecnocel: 1 renglón (solo CAB01, 4 unidades), renumerado desde 1.
        $this->assertSame(1, $tecnocel->renglones);
        $this->assertSame(4 * 1000, $tecnocel->total);
        $this->assertStringContainsString('TECNOCEL.dbo.GVA21', $tecnocel->gva21);
        $this->assertStringNotContainsString("'CAB02'", $tecnocel->gva03[0]);
    }

    public function test_base_sin_renglones_devuelve_null(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'CAB01', 5, 500, marcas: 0, tecnocel: 5);  // todo Tecnocel
        $p->load('lineas');

        $this->assertNull(PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 1));
        $this->assertNotNull(PedidoTangoSql::paraBase($p, 'tecnocel', $this->ctx(), 1));
    }

    public function test_tecnocel_aplica_neto_de_iva(): void
    {
        $p = $this->pedido();
        $p->update(['iva_quitado' => 21.00]);
        $this->linea($p, 'CAB01', 2, 1210, marcas: 0, tecnocel: 2);  // 1210 IVA incl.
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'tecnocel', $this->ctx(), 1);

        // PRECIO neto = 1210 / 1.21 = 1000.
        $this->assertSame(2 * 1000, $r->total);
        $this->assertStringContainsString('1000', $r->gva03[0]);
    }

    public function test_talonario_segun_categoria_iva(): void
    {
        $this->assertSame(1, PedidoTangoSql::talonario('marcas', 1));   // RI -> factura A
        $this->assertSame(10, PedidoTangoSql::talonario('marcas', 9));
        $this->assertSame(4, PedidoTangoSql::talonario('marcas', 5));
        $this->assertSame(1, PedidoTangoSql::talonario('tecnocel', 9)); // Tecnocel siempre 1
    }

    public function test_escapa_comillas_en_codigo(): void
    {
        $p = $this->pedido();
        $this->linea($p, "AB'CD", 1, 100);
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 1);

        // La comilla simple se duplica para T-SQL.
        $this->assertStringContainsString("'AB''CD'", $r->gva03[0]);
    }

    public function test_advierte_codigo_demasiado_largo(): void
    {
        $p = $this->pedido();
        $this->linea($p, str_repeat('X', 16), 1, 100);  // 16 > 15
        $p->load('lineas');

        $r = PedidoTangoSql::paraBase($p, 'marcas', $this->ctx(), 1);

        $this->assertNotEmpty($r->advertencias);
    }

    public function test_base_desconocida_falla(): void
    {
        $p = $this->pedido();
        $this->linea($p, 'CAB01', 1, 100);
        $p->load('lineas');

        $this->expectException(\InvalidArgumentException::class);
        PedidoTangoSql::paraBase($p, 'otra', $this->ctx(), 1);
    }
}

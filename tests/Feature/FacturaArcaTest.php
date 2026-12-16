<?php

namespace Tests\Feature;

use App\Mail\FacturaMail;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Pedido;
use App\Support\Arca\ArcaException;
use App\Support\Arca\ClienteWsfe;
use App\Support\Arca\Facturador;
use App\Support\Arca\FacturaPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Doble de WSFE: numeración en memoria, CAE inventado y fallas a pedido. */
class WsfeFalso implements ClienteWsfe
{
    public int $ultimo = 41;

    public array $emitidos = [];   // numero => imp_total

    public int $solicitudes = 0;

    public ?string $fallar = null;    // 'red' | 'rechazo' | 'perder_respuesta'

    public ?array $ultimoDetalle = null;

    public function ultimoAutorizado(int $ptoVta, int $tipoCbte): int
    {
        return $this->ultimo;
    }

    public function solicitarCae(array $cabecera, array $detalle): array
    {
        $this->solicitudes++;
        $this->ultimoDetalle = $detalle;
        if ($this->fallar === 'red') {
            throw new ArcaException('timeout');
        }
        if ($this->fallar === 'rechazo') {
            return ['resultado' => 'R', 'cae' => null, 'cae_vto' => null, 'errores' => ['[10016] numero no correlativo']];
        }
        $this->ultimo = $detalle['CbteDesde'];
        $this->emitidos[$detalle['CbteDesde']] = $detalle['ImpTotal'];
        if ($this->fallar === 'perder_respuesta') {
            throw new ArcaException('se cortó la conexión después de autorizar');
        }

        return ['resultado' => 'A', 'cae' => '76123456789012', 'cae_vto' => '20261222', 'errores' => []];
    }

    public function consultar(int $ptoVta, int $tipoCbte, int $numero): ?array
    {
        if (! isset($this->emitidos[$numero])) {
            return null;
        }

        return ['cae' => '76999999999999', 'cae_vto' => '20261222', 'imp_total' => $this->emitidos[$numero], 'doc_nro' => '0', 'fecha' => '20261212'];
    }

    public function dummy(): array
    {
        return ['app' => 'OK', 'db' => 'OK', 'auth' => 'OK'];
    }
}

class FacturaArcaTest extends TestCase
{
    use RefreshDatabase;

    private WsfeFalso $ws;

    protected function setUp(): void
    {
        parent::setUp();
        config(['arca.habilitado' => true, 'arca.entorno' => 'homologacion', 'arca.cuit' => '30715452134', 'arca.pto_vta' => 9]);
        $this->ws = new WsfeFalso;
        $this->app->instance(ClienteWsfe::class, $this->ws);
    }

    /** Pedido con renglones [subtotal, alícuota]. */
    private function pedido(array $lineas, int $descuento = 0, int $envio = 0, string $email = 'cliente@example.com'): Pedido
    {
        $cli = Cliente::firstOrCreate(['cod_client' => 'W00001'], [
            'razon_social' => 'JUAN PEREZ', 'cuit' => '', 'email' => $email,
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
        $p = Pedido::create([
            'numero' => 'P-' . str_pad((string) (Pedido::count() + 1), 5, '0', STR_PAD_LEFT),
            'cliente_id' => $cli->id, 'cod_client' => $cli->cod_client, 'razon_social' => 'JUAN PEREZ',
            'dolar' => 1000, 'total' => 0, 'unidades' => 0, 'estado' => 'en_espera', 'metodo_pago' => 'mercadopago',
        ]);
        $total = 0;
        foreach ($lineas as $i => [$subtotal, $iva]) {
            $p->lineas()->create([
                'codigo' => "ART{$i}", 'descripcion' => "Articulo {$i}", 'rubro' => '', 'cantidad' => 1,
                'precio_usd' => 0, 'precio_pesos' => $subtotal, 'subtotal' => $subtotal, 'iva_porcentaje' => $iva,
            ]);
            $total += $subtotal;
        }
        $p->update(['total' => $total - $descuento + $envio, 'descuento' => $descuento, 'envio_costo' => $envio, 'unidades' => count($lineas)]);

        return $p->fresh();
    }

    private function pagar(Pedido $p): ?Factura
    {
        $p->forceFill(['pagado_at' => now(), 'mp_status' => 'approved'])->save();

        return Factura::where('pedido_id', $p->id)->first();
    }

    public function test_al_pagar_se_crea_la_factura_pendiente_con_iva_discriminado(): void
    {
        $f = $this->pagar($this->pedido([[121000, 21]]));

        $this->assertNotNull($f);
        $this->assertSame('pendiente', $f->estado);
        $this->assertSame(Factura::FACTURA_B, $f->tipo_cbte);
        $this->assertEquals(121000, $f->imp_total);
        $this->assertEquals(100000, $f->imp_neto);
        $this->assertEquals(21000, $f->imp_iva);
        $this->assertSame([['id' => 5, 'alicuota' => 21, 'base' => 100000, 'importe' => 21000]], $f->iva_detalle);
    }

    public function test_deshabilitado_no_crea_factura(): void
    {
        config(['arca.habilitado' => false]);

        $this->assertNull($this->pagar($this->pedido([[1000, 21]])));
    }

    public function test_dos_alicuotas_descuento_y_envio_cuadran_con_el_total_cobrado(): void
    {
        // 10.000 al 21% + 5.000 al 10,5% − 1.500 de descuento + 2.000 de envío = 15.500
        $p = $this->pedido([[10000, 21], [5000, 10.5]], descuento: 1500, envio: 2000);
        $imp = Facturador::importes($p);

        $this->assertEquals(15500, $imp['total']);
        $this->assertEqualsWithDelta($imp['total'], $imp['neto'] + $imp['iva'], 0.001);
        $this->assertCount(2, $imp['detalle']);
        // 21%: 10.000 − 1.000 (2/3 del descuento) + 2.000 envío = 11.000
        $g21 = collect($imp['detalle'])->firstWhere('id', 5);
        $this->assertEqualsWithDelta(11000, $g21['base'] + $g21['importe'], 0.001);
        // 10,5%: 5.000 − 500 = 4.500
        $g105 = collect($imp['detalle'])->firstWhere('id', 4);
        $this->assertEqualsWithDelta(4500, $g105['base'] + $g105['importe'], 0.001);
    }

    public function test_total_que_no_cuadra_no_se_factura(): void
    {
        $p = $this->pedido([[1000, 21]]);
        $p->update(['total' => 999]);

        $this->expectException(\UnexpectedValueException::class);
        Facturador::importes($p->fresh());
    }

    public function test_emite_con_numero_correlativo_y_cae(): void
    {
        $f = Facturador::emitir($this->pagar($this->pedido([[121000, 21]])));

        $this->assertSame('emitida', $f->estado);
        $this->assertSame(42, $f->numero);
        $this->assertSame('76123456789012', $f->cae);
        $this->assertSame('0009-00000042', $f->numeroFormateado());
        $this->assertSame(1, $this->ws->ultimoDetalle['Concepto']);
        $this->assertSame(5, $this->ws->ultimoDetalle['CondicionIVAReceptorId']);
        $this->assertSame(99, $this->ws->ultimoDetalle['DocTipo']);
    }

    public function test_error_de_red_queda_en_error_y_el_reintento_emite(): void
    {
        $f = $this->pagar($this->pedido([[1000, 21]]));
        $this->ws->fallar = 'red';
        $f = Facturador::emitir($f);
        $this->assertSame('error', $f->estado);
        $this->assertSame(1, $f->intentos);

        $this->ws->fallar = null;
        $f = Facturador::emitir($f);
        $this->assertSame('emitida', $f->estado);
    }

    public function test_respuesta_perdida_no_duplica_la_factura(): void
    {
        $f = $this->pagar($this->pedido([[1000, 21]]));
        $this->ws->fallar = 'perder_respuesta';   // ARCA autorizó, pero no nos enteramos
        $f = Facturador::emitir($f);
        $this->assertSame('error', $f->estado);
        $this->assertSame(42, $f->numero);

        $this->ws->fallar = null;
        $f = Facturador::emitir($f);

        $this->assertSame('emitida', $f->estado);
        $this->assertSame(42, $f->numero);
        $this->assertSame('76999999999999', $f->cae);   // adoptó el CAE consultado
        $this->assertSame(1, $this->ws->solicitudes);   // NO pidió un segundo comprobante
    }

    public function test_rechazo_de_arca_queda_rechazada_para_revisar(): void
    {
        $this->ws->fallar = 'rechazo';
        $f = Facturador::emitir($this->pagar($this->pedido([[1000, 21]])));

        $this->assertSame('rechazada', $f->estado);
        $this->assertNull($f->numero);
        $this->assertStringContainsString('10016', $f->ultimo_error);
    }

    public function test_pagar_dos_veces_no_crea_dos_facturas(): void
    {
        $p = $this->pedido([[1000, 21]]);
        $this->pagar($p);
        Facturador::crearParaPedido($p->fresh());

        $this->assertSame(1, Factura::count());
    }

    public function test_comando_emite_y_manda_el_mail_con_pdf(): void
    {
        Mail::fake();
        $this->pagar($this->pedido([[121000, 21]]));

        $this->artisan('arca:emitir')->assertSuccessful();

        $f = Factura::first();
        $this->assertSame('emitida', $f->estado);
        $this->assertNotNull($f->enviada_at);
        Mail::assertSent(FacturaMail::class, fn ($m) => $m->hasTo('cliente@example.com'));
    }

    public function test_pdf_de_factura_emitida(): void
    {
        $f = Facturador::emitir($this->pagar($this->pedido([[121000, 21]])));
        $pdf = FacturaPdf::generar($f);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringStartsWith('data:image/png;base64,', FacturaPdf::qr($f));
    }

    public function test_datos_del_emisor_salen_de_config(): void
    {
        config(['arca.emisor' => ['domicilio' => 'San Luis 1709, Mar del Plata', 'iibb' => '30715452134', 'inicio' => '01/12/2016']]);
        $e = FacturaPdf::emisor();

        $this->assertSame('San Luis 1709, Mar del Plata', $e['domicilio']);
        $this->assertSame('30715452134', $e['iibb']);
        $this->assertSame('01/12/2016', $e['inicio']);
    }

    /** Los clientes reales (no el doble) tienen que al menos cargar: un error de sintaxis ahí no lo ve ningún otro test. */
    public function test_clientes_reales_de_arca_cargan(): void
    {
        $this->assertInstanceOf(\App\Support\Arca\Wsaa::class, new \App\Support\Arca\Wsaa('wsfe'));
        $this->assertInstanceOf(ClienteWsfe::class, new \App\Support\Arca\Wsfe);
    }

    public function test_cliente_solo_descarga_sus_facturas(): void
    {
        $f = Facturador::emitir($this->pagar($this->pedido([[1000, 21]])));
        $otro = Cliente::create([
            'cod_client' => 'W00002', 'razon_social' => 'OTRO', 'cuit' => '', 'email' => 'otro@example.com',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);

        $this->actingAs($otro)->get(route('factura.cliente', $f))->assertForbidden();
        $this->actingAs($f->pedido->cliente)->get(route('factura.cliente', $f))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}

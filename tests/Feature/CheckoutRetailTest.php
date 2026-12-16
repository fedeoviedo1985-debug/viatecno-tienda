<?php

namespace Tests\Feature;

use App\Livewire\CarritoPedido;
use App\Models\Ajuste;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Carrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

// Checkout retail: envíos (costo congelado en el pedido, visible antes de pagar)
// y Mercado Pago (preferencia al confirmar + webhook verificado e idempotente).
class CheckoutRetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Ajustes::olvidar();   // el memo estático sobrevive entre tests del proceso
    }

    private function ajuste(string $clave, string $valor): void
    {
        Ajuste::updateOrCreate(['clave' => $clave], ['valor' => $valor, 'tipo' => 'text', 'grupo' => 'test', 'etiqueta' => $clave]);
        \App\Support\Ajustes::olvidar();   // el memo por request no ve el cambio si no
    }

    private function clienteConCarrito(): Cliente
    {
        $cliente = Cliente::create([
            'cod_client' => 'W00001', 'razon_social' => 'ANA PÉREZ', 'cuit' => '',
            'password' => 'x', 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true, 'es_retail' => true,
        ]);
        $this->actingAs($cliente);

        Producto::create([
            'codigo' => 'SC1', 'descripcion' => 'PARLANTE JBL', 'rubro' => 'PARLANTES',
            'categoria' => 'audio', 'subcategoria' => '', 'grupo' => 'G', 'color' => null,
            'precio_usd' => 0, 'precio_pesos' => 10000, 'stock' => 5,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
        Carrito::vaciar();
        Carrito::quitarCupon();
        Carrito::agregar('SC1', 2);   // subtotal $20.000

        return $cliente;
    }

    // --- Envíos ---

    public function test_envio_a_domicilio_suma_su_costo_al_total(): void
    {
        $this->ajuste('envio_domicilio_costo', '3500');
        $this->clienteConCarrito();

        Livewire::test(CarritoPedido::class)
            ->set('envioMetodo', 'domicilio')
            ->set('envioDireccion', 'Av. Colón 1234, Mar del Plata')
            ->set('envioCp', '7600')
            ->call('confirmar');

        $p = Pedido::first();
        $this->assertSame('domicilio', $p->envio_metodo);
        $this->assertSame(3500, $p->envio_costo);
        $this->assertSame('Av. Colón 1234, Mar del Plata', $p->envio_direccion);
        $this->assertSame(20000 + 3500, $p->total);
    }

    public function test_domicilio_sin_direccion_no_confirma(): void
    {
        $this->ajuste('envio_domicilio_costo', '3500');
        $this->clienteConCarrito();

        Livewire::test(CarritoPedido::class)
            ->set('envioMetodo', 'domicilio')
            ->call('confirmar')
            ->assertHasErrors(['envioDireccion']);

        $this->assertSame(0, Pedido::count());
    }

    public function test_envio_gratis_desde_monto(): void
    {
        $this->ajuste('envio_domicilio_costo', '3500');
        $this->ajuste('envio_gratis_activo', '1');
        $this->ajuste('envio_gratis_monto', '15000');   // subtotal 20.000 ≥ 15.000 → gratis
        $this->clienteConCarrito();

        Livewire::test(CarritoPedido::class)
            ->set('envioMetodo', 'domicilio')
            ->set('envioDireccion', 'Av. Colón 1234')
            ->call('confirmar');

        $p = Pedido::first();
        $this->assertSame(0, $p->envio_costo);
        $this->assertSame(20000, $p->total);
    }

    public function test_envio_al_interior_es_a_coordinar_sin_costo(): void
    {
        $this->ajuste('envio_interior_activo', '1');
        $this->clienteConCarrito();

        // El flete al interior no se cobra online (se coordina); pide dirección de destino.
        Livewire::test(CarritoPedido::class)
            ->set('envioMetodo', 'interior')
            ->set('envioDireccion', 'San Luis 500, San Luis capital')
            ->set('envioCp', '5700')
            ->call('confirmar');

        $p = Pedido::first();
        $this->assertSame('interior', $p->envio_metodo);
        $this->assertSame(0, $p->envio_costo);   // a coordinar: no suma al checkout
        $this->assertSame(20000, $p->total);
        $this->assertSame('A coordinar', \App\Support\Envios::etiquetaCosto('interior', 20000));
    }

    public function test_domicilio_pagado_al_repartidor_no_se_cobra_ni_factura(): void
    {
        $this->ajuste('envio_domicilio_costo', '5000');
        $this->ajuste('envio_domicilio_a_coordinar', '1');
        $this->ajuste('envio_domicilio_texto', 'Lo abonás al repartidor.');
        $this->clienteConCarrito();

        Livewire::test(CarritoPedido::class)
            ->set('envioMetodo', 'domicilio')
            ->assertSee('Lo abonás al repartidor.')
            ->set('envioDireccion', 'Av. Colón 1234, Mar del Plata')
            ->call('confirmar');

        $p = Pedido::first();
        $this->assertSame('domicilio', $p->envio_metodo);
        $this->assertSame(0, $p->envio_costo);
        $this->assertSame(20000, $p->total);
        $this->assertSame('A coordinar', \App\Support\Envios::etiquetaCosto('domicilio', 20000));
    }

    public function test_retiro_en_local_no_suma_costo(): void
    {
        $this->ajuste('envio_domicilio_costo', '3500');
        $this->clienteConCarrito();

        Livewire::test(CarritoPedido::class)
            ->set('envioMetodo', 'retiro')
            ->call('confirmar');

        $p = Pedido::first();
        $this->assertSame('retiro', $p->envio_metodo);
        $this->assertSame(0, $p->envio_costo);
        $this->assertSame(20000, $p->total);
    }

    // --- Mercado Pago ---

    private function habilitarMp(): void
    {
        $this->ajuste('modulo_mercadopago', '1');
        $this->ajuste('mercadopago_access_token', 'TEST-token');
        $this->ajuste('mercadopago_webhook_secret', 'secreto-webhook');
    }

    public function test_confirmar_con_mp_crea_preferencia_y_redirige_al_checkout(): void
    {
        $this->habilitarMp();
        Http::fake([
            'api.mercadopago.com/checkout/preferences' => Http::response([
                'id' => 'PREF-123',
                'init_point' => 'https://mp.example/init',
                'sandbox_init_point' => 'https://mp.example/sandbox',
            ]),
        ]);
        $this->clienteConCarrito();

        Livewire::test(CarritoPedido::class)
            ->set('metodoPago', 'mercadopago')
            ->call('confirmar')
            ->assertRedirect('https://mp.example/sandbox');   // sandbox (producción apagada)

        $p = Pedido::first();
        $this->assertSame('PREF-123', $p->mp_preference_id);
        $this->assertNull($p->pagado_at);   // pagado lo pone SOLO el webhook

        Http::assertSent(fn ($req) => $req->url() === 'https://api.mercadopago.com/checkout/preferences'
            && $req->hasHeader('X-Idempotency-Key', 'pedido-' . $p->numero)
            && $req['external_reference'] === $p->numero
            && (float) $req['items'][0]['unit_price'] === (float) $p->total);
    }

    public function test_si_mp_falla_el_pedido_queda_creado_igual(): void
    {
        $this->habilitarMp();
        Http::fake(['api.mercadopago.com/*' => Http::response(['error' => 'x'], 500)]);
        $this->clienteConCarrito();

        Livewire::test(CarritoPedido::class)
            ->set('metodoPago', 'mercadopago')
            ->call('confirmar')
            ->assertRedirect(route('mis-pedidos'));

        $this->assertSame(1, Pedido::count());
        $this->assertNull(Pedido::first()->mp_preference_id);
    }

    /** Firma un webhook como lo hace MP (HMAC del manifest con el secret). */
    private function firmarWebhook(string $dataId, string $secret = 'secreto-webhook'): array
    {
        $ts = (string) time();   // reciente: MP firma cada entrega con ts fresco (anti-replay)
        $requestId = 'req-abc';
        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";
        $v1 = hash_hmac('sha256', $manifest, $secret);

        return ['x-signature' => "ts={$ts},v1={$v1}", 'x-request-id' => $requestId];
    }

    private function pedidoMp(): Pedido
    {
        $this->clienteConCarrito();
        Livewire::test(CarritoPedido::class)->call('confirmar');

        return Pedido::first();
    }

    public function test_webhook_ipn_viejo_marca_via_reconsulta_aunque_la_firma_no_valide(): void
    {
        // MP entrega los pagos reales por su IPN viejo (?id=X&topic=payment), cuya
        // x-signature NO valida. El webhook igual autentica re-consultando el pago a
        // MP (fuente de verdad) y marca pagado. Es el corazón del arreglo.
        $this->habilitarMp();
        $pedido = $this->pedidoMp();
        Http::fake([
            'api.mercadopago.com/v1/payments/42' => Http::response([
                'id' => 42, 'status' => 'approved', 'external_reference' => $pedido->numero,
            ]),
        ]);

        // Formato viejo, sin firma válida: igual debe marcar pagado.
        $this->postJson(route('webhooks.mercadopago') . '?id=42&topic=payment', [])->assertOk();

        $pedido->refresh();
        $this->assertNotNull($pedido->pagado_at);
        $this->assertSame('42', $pedido->mp_payment_id);
        $this->assertSame('approved', $pedido->mp_status);
    }

    public function test_webhook_de_pago_ajeno_no_marca(): void
    {
        // La seguridad la da la RE-CONSULTA: un pago cuyo external_reference no es de un
        // pedido nuestro NO marca nada, aunque el mensaje llegue sin firma.
        $this->habilitarMp();
        $pedido = $this->pedidoMp();
        Http::fake([
            'api.mercadopago.com/v1/payments/99' => Http::response([
                'id' => 99, 'status' => 'approved', 'external_reference' => 'PEDIDO-AJENO',
            ]),
        ]);

        $this->postJson(route('webhooks.mercadopago') . '?id=99&topic=payment', [])->assertOk();

        $this->assertNull($pedido->fresh()->pagado_at);
    }

    public function test_webhook_approved_marca_pagado_y_es_idempotente(): void
    {
        $this->habilitarMp();
        $pedido = $this->pedidoMp();
        Http::fake([
            'api.mercadopago.com/v1/payments/42' => Http::response([
                'id' => 42, 'status' => 'approved', 'external_reference' => $pedido->numero,
            ]),
        ]);

        $headers = $this->firmarWebhook('42');
        $payload = ['type' => 'payment', 'data' => ['id' => '42']];

        $this->postJson(route('webhooks.mercadopago') . '?data_id=42', $payload, $headers)->assertOk();

        $pedido->refresh();
        $this->assertNotNull($pedido->pagado_at);
        $this->assertSame('42', $pedido->mp_payment_id);
        $this->assertSame('approved', $pedido->mp_status);
        $primerPagadoAt = $pedido->pagado_at;

        // Reentrega del MISMO webhook: 200 y nada cambia.
        $this->postJson(route('webhooks.mercadopago') . '?data_id=42', $payload, $headers)->assertOk();
        $this->assertTrue($primerPagadoAt->eq($pedido->fresh()->pagado_at));
    }

    public function test_webhook_rejected_no_marca_pagado(): void
    {
        $this->habilitarMp();
        $pedido = $this->pedidoMp();
        Http::fake([
            'api.mercadopago.com/v1/payments/43' => Http::response([
                'id' => 43, 'status' => 'rejected', 'external_reference' => $pedido->numero,
            ]),
        ]);

        $this->postJson(route('webhooks.mercadopago') . '?data_id=43', ['type' => 'payment', 'data' => ['id' => '43']], $this->firmarWebhook('43'))
            ->assertOk();

        $pedido->refresh();
        $this->assertNull($pedido->pagado_at);
        $this->assertSame('rejected', $pedido->mp_status);
    }

    public function test_sin_credenciales_mp_no_aparece_como_metodo(): void
    {
        $this->clienteConCarrito();

        $metodos = (new CarritoPedido)->metodosDisponibles();
        $this->assertArrayNotHasKey('mercadopago', $metodos);
    }
}

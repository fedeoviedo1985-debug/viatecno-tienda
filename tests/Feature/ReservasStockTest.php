<?php

namespace Tests\Feature;

use App\Livewire\CarritoPedido;
use App\Models\Ajuste;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Ajustes;
use App\Support\Carrito;
use App\Support\Categoria;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

// Sistema de reservas de stock (decisión Lucas 2026-06-23). Todo detrás del interruptor
// `reservas_stock_activo`: estos tests lo prenden; con el flag apagado la web sigue igual.
class ReservasStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Prende el interruptor maestro + carga un texto de condiciones para el cartel.
        Ajuste::create(['clave' => 'reservas_stock_activo', 'tipo' => 'bool', 'grupo' => 'reservas', 'etiqueta' => 'x', 'valor' => '1', 'orden' => 0]);
        Ajuste::create(['clave' => 'condiciones_texto', 'tipo' => 'textarea', 'grupo' => 'reservas', 'etiqueta' => 'x', 'valor' => 'Condiciones de prueba.', 'orden' => 1]);
        Ajustes::olvidar();
    }

    protected function tearDown(): void
    {
        // El memo de Ajustes es estático: si no se limpia, el flag "reservas activas" se filtra
        // a los tests de otros archivos que corren después (ej. VigenciaPrecioTest).
        Ajustes::olvidar();
        parent::tearDown();
    }

    private function producto(string $codigo, int $stock = 1, float $usd = 2.0): Producto
    {
        $desc = 'SILICON CASE A06 NEGRO';
        $sep = Variante::separar($desc);
        $cat = Categoria::de('SILICON CASE');
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => 'SILICON CASE',
            'categoria' => $cat, 'subcategoria' => Categoria::subDe($cat, 'SILICON CASE'),
            'grupo' => 'SILICON CASE||' . mb_strtoupper($sep['base']), 'color' => $sep['color'],
            'precio_usd' => $usd, 'stock' => $stock, 'reservado' => 0,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    private function cliente(string $cod = '00001'): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => 'CLIENTE ' . $cod, 'localidad' => 'NECOCHEA',
            'cuit' => '20304050607', 'password' => 'x', 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    /** Confirmar reserva el stock: baja el disponible y deja la línea atada al código real. */
    public function test_confirmar_reserva_el_stock(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);
        $prod = $this->producto('SC1', stock: 5);
        Carrito::vaciar();
        Carrito::agregar('SC1', 2);

        Livewire::test(CarritoPedido::class)->set('aceptaCondiciones', true)->call('confirmar');

        $this->assertSame(1, Pedido::count());
        $this->assertSame(2, (int) $prod->fresh()->reservado);
        $this->assertSame(3, $prod->fresh()->disponible());   // 5 − 2
        $this->assertSame('SC1', Pedido::first()->lineas->first()->codigo_stock);
    }

    /** Dos clientes, el último artículo: el primero que envía se lo queda; el segundo no puede. */
    public function test_segundo_cliente_no_puede_reservar_lo_agotado(): void
    {
        $prod = $this->producto('SC1', stock: 1);

        // Cliente A: se queda con la única unidad.
        $this->actingAs($this->cliente('00001'));
        Carrito::vaciar();
        Carrito::agregar('SC1', 1);
        Livewire::test(CarritoPedido::class)->set('aceptaCondiciones', true)->call('confirmar');

        // Cliente B: arma el mismo producto e intenta enviar → se agotó, NO se crea su pedido.
        $this->actingAs($this->cliente('00002'));
        Carrito::vaciar();
        Carrito::agregar('SC1', 1);
        $comp = Livewire::test(CarritoPedido::class)->set('aceptaCondiciones', true)->call('confirmar');

        $this->assertSame(1, Pedido::count());          // solo el de A: el de B NO se creó
        $this->assertSame(1, (int) $prod->fresh()->reservado);
        $this->assertSame(0, $prod->fresh()->disponible());
        $this->assertSame(1, Carrito::cantidadTotal()); // el de B NO se vació (puede ajustar)
        $comp->assertSee('mientras armabas tu pedido'); // se le avisó qué se agotó
    }

    /** Carrito mixto: si UN artículo se agotó, no se crea el pedido ni se reserva el resto. */
    public function test_carrito_mixto_aborta_entero_si_uno_se_agoto(): void
    {
        $hay = $this->producto('SC1', stock: 5);
        $agotado = $this->producto('SC2', stock: 1);

        // Otro cliente ya se llevó la única unidad de SC2.
        $this->actingAs($this->cliente('00009'));
        Carrito::vaciar();
        Carrito::agregar('SC2', 1);
        Livewire::test(CarritoPedido::class)->set('aceptaCondiciones', true)->call('confirmar');

        // El cliente arma SC1 (hay) + SC2 (agotado) → aborta todo.
        $this->actingAs($this->cliente('00001'));
        Carrito::vaciar();
        Carrito::agregar('SC1', 2);
        Carrito::agregar('SC2', 1);
        $comp = Livewire::test(CarritoPedido::class)->set('aceptaCondiciones', true)->call('confirmar');

        $this->assertSame(1, Pedido::count());                 // solo el del cliente 00009
        $this->assertSame(0, (int) $hay->fresh()->reservado);  // SC1 NO se reservó (rollback)
        $comp->assertSee('mientras armabas tu pedido');
    }

    /** Cancelar libera la reserva: el stock vuelve a estar disponible. */
    public function test_cancelar_libera_la_reserva(): void
    {
        $this->actingAs($this->cliente());
        $prod = $this->producto('SC1', stock: 5);
        Carrito::vaciar();
        Carrito::agregar('SC1', 3);
        Livewire::test(CarritoPedido::class)->set('aceptaCondiciones', true)->call('confirmar');
        $this->assertSame(3, (int) $prod->fresh()->reservado);

        Pedido::first()->cancelar('cliente', 'Prueba');

        $this->assertSame(0, (int) $prod->fresh()->reservado);
        $this->assertNotNull(Pedido::first()->stock_liberado_at);
    }

    /** Subir a Tango libera la reserva (Tango ya descontó el stock real). */
    public function test_subir_a_tango_libera_la_reserva(): void
    {
        $this->actingAs($this->cliente());
        $prod = $this->producto('SC1', stock: 5);
        Carrito::vaciar();
        Carrito::agregar('SC1', 2);
        Livewire::test(CarritoPedido::class)->set('aceptaCondiciones', true)->call('confirmar');
        $pedido = Pedido::first();
        $this->assertSame(2, (int) $prod->fresh()->reservado);

        $pedido->update(['subido_tango_at' => now()]);
        $pedido->liberarStock();

        $this->assertSame(0, (int) $prod->fresh()->reservado);
    }

    /** Sin aceptar las condiciones no se puede enviar el pedido (cartel obligatorio). */
    public function test_cartel_obligatorio_bloquea_el_envio(): void
    {
        $this->actingAs($this->cliente());
        $this->producto('SC1', stock: 5);
        Carrito::vaciar();
        Carrito::agregar('SC1', 1);

        Livewire::test(CarritoPedido::class)->call('confirmar')   // sin aceptar
            ->assertHasErrors('aceptaCondiciones');

        $this->assertSame(0, Pedido::count());
    }

    /** Fase 4 — el carrito avisa en vivo si un artículo se quedó sin stock (otro lo reservó). */
    public function test_carrito_avisa_en_vivo_si_se_agoto(): void
    {
        $prod = $this->producto('SC1', stock: 1);
        $this->actingAs($this->cliente('00001'));
        Carrito::vaciar();
        Carrito::agregar('SC1', 1);

        // Con stock, el carrito no muestra el aviso.
        Livewire::test(CarritoPedido::class)->assertDontSee('ya no tiene stock');

        // Otro cliente reserva la única unidad → el carrito (al refrescarse) avisa.
        $prod->reservar(1);
        $this->assertSame(0, $prod->fresh()->disponible());

        Livewire::test(CarritoPedido::class)->assertSee('ya no tiene stock');
    }

    /** Stock NEGATIVO de Tango (artículo sobrevendido): no es ofrecible ni reservable. */
    public function test_stock_negativo_no_es_ofrecible_ni_reservable(): void
    {
        $prod = $this->producto('SC1', stock: 5);
        $prod->update(['stock' => -3]);
        $prod->refresh();

        $this->assertSame(0, $prod->disponible());
        $this->assertFalse(Producto::publicable()->where('codigo', 'SC1')->exists());
        $this->assertFalse($prod->reservar(1));   // no se reserva lo que no hay
    }

    /** Con reservas activas, las 48 hs cuentan desde "Listo para abonar", no desde el envío. */
    public function test_vigencia_cuenta_desde_finalizado(): void
    {
        $cli = $this->cliente();
        $p = Pedido::create(['numero' => Pedido::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'T', 'dolar' => 1000, 'total' => 1000, 'unidades' => 1, 'estado' => 'listo']);
        // Confirmado hace 3 días, pero todavía NO finalizado → el reloj no arrancó.
        $p->forceFill(['created_at' => now()->subDays(3)])->save();
        $this->assertFalse($p->vigenciaVence()->isPast());

        // Lo finalizan hace 49 hs → vencido.
        $p->update(['finalizado_at' => now()->subHours(49)]);
        $this->assertTrue($p->fresh()->vigenciaVence()->isPast());
    }

    /** El comando CANCELA los pedidos finalizados e impagos vencidos (en vez de reajustar). */
    public function test_comando_cancela_vencido(): void
    {
        Cache::put('dolar_bna', ['venta' => 1500]);   // hay dólar, pero con reservas NO reajusta
        $cli = $this->cliente();
        $p = Pedido::create(['numero' => Pedido::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'T', 'dolar' => 1000, 'total' => 1000, 'unidades' => 1, 'estado' => 'listo',
            'finalizado_at' => now()->subHours(49)]);

        $this->artisan('pedidos:reajustar-dolar')->assertSuccessful();

        $this->assertTrue($p->fresh()->cancelado());
        $this->assertSame(1000, (int) $p->fresh()->dolar);   // NO se reajustó
    }

    /** Guardrail: un pedido con el pago YA notificado no se cancela por vencimiento. */
    public function test_comando_no_cancela_con_pago_notificado(): void
    {
        $cli = $this->cliente();
        $p = Pedido::create(['numero' => Pedido::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'T', 'dolar' => 1000, 'total' => 1000, 'unidades' => 1, 'estado' => 'listo',
            'finalizado_at' => now()->subHours(49), 'pago_notificado_at' => now()->subHours(1)]);

        $this->artisan('pedidos:reajustar-dolar')->assertSuccessful();

        $this->assertFalse($p->fresh()->cancelado());
    }
}

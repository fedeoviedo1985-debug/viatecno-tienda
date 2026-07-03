<?php

namespace Tests\Feature;

use App\Livewire\CarritoPedido;
use App\Livewire\MisPedidos;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Carrito;
use App\Support\Categoria;
use App\Support\ExportadorPedido;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PedidoTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $desc, string $rubro, float $usd = 2.0): Producto
    {
        $sep = Variante::separar($desc);
        $cat = Categoria::de($rubro);
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => $rubro,
            'categoria' => $cat, 'subcategoria' => Categoria::subDe($cat, $rubro),
            'grupo' => mb_strtoupper($rubro) . '||' . mb_strtoupper($sep['base']),
            'color' => $sep['color'], 'precio_usd' => $usd, 'stock' => 5,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    private function cliente(string $cod = '00001'): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => 'CLIENTE ' . $cod, 'localidad' => 'NECOCHEA',
            'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    public function test_confirmar_como_invitado_redirige_a_login_sin_perder_carrito(): void
    {
        // Retail: navegar y armar carrito es libre; para ENVIAR el pedido hay que
        // identificarse. El carrito de sesión NO se pierde en el intento.
        $this->producto('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');
        Carrito::vaciar();
        Carrito::agregar('SC1', 2);

        Livewire::test(CarritoPedido::class)
            ->call('confirmar')
            ->assertRedirect(route('login'));

        $this->assertSame(0, Pedido::count());
        $this->assertSame(2, Carrito::cantidadTotal());
    }

    public function test_confirmar_crea_pedido_congela_precio_y_vacia_carrito(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);
        $this->producto('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE', usd: 3.0);
        Carrito::vaciar();
        Carrito::agregar('SC1', 2);

        $dolar = \App\Support\Dolar::venta();

        Livewire::test(CarritoPedido::class)->call('confirmar');

        $pedido = Pedido::first();
        $this->assertNotNull($pedido);
        $this->assertSame('en_espera', $pedido->estado);
        $this->assertStringStartsWith('P-', $pedido->numero);
        $this->assertSame(2, $pedido->unidades);
        $this->assertCount(1, $pedido->lineas);

        $linea = $pedido->lineas->first();
        $this->assertSame(2, $linea->cantidad);
        // Precio congelado al dólar del momento.
        $this->assertSame((int) round(3.0 * $dolar), $linea->precio_pesos);
        $this->assertSame($linea->precio_pesos * 2, $linea->subtotal);
        $this->assertSame($pedido->total, $linea->subtotal);

        // El carrito quedó vacío.
        $this->assertSame(0, Carrito::cantidadTotal());
    }

    public function test_numeracion_correlativa(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);
        $this->producto('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');

        Carrito::vaciar();
        Carrito::agregar('SC1', 1);
        Livewire::test(CarritoPedido::class)->call('confirmar');
        Carrito::agregar('SC1', 1);
        Livewire::test(CarritoPedido::class)->call('confirmar');

        $this->assertSame(['P-00001', 'P-00002'], Pedido::orderBy('id')->pluck('numero')->all());
    }

    public function test_exporta_excel_del_pedido(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);
        $this->producto('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');
        Carrito::vaciar();
        Carrito::agregar('SC1', 1);
        Livewire::test(CarritoPedido::class)->call('confirmar');

        $ruta = ExportadorPedido::xlsx(Pedido::first()->load('lineas'));
        $this->assertFileExists($ruta);
        $this->assertGreaterThan(0, filesize($ruta));
        @unlink($ruta);
    }

    public function test_excel_formato_generador_y_nombre(): void
    {
        $cli = $this->cliente('00446');   // localidad NECOCHEA (del helper)
        $cli->update(['razon_social' => 'HANSEN EDGAR HORACIO']);
        $this->actingAs($cli);
        $this->producto('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');
        Carrito::vaciar();
        Carrito::agregar('SC1', 1);
        Livewire::test(CarritoPedido::class)->call('confirmar');
        $pedido = Pedido::first()->load('lineas');

        // Nombre de descarga: "RAZÓN SOCIAL DDMMYY.xlsx".
        $fecha = $pedido->created_at->format('dmy');
        $this->assertSame("HANSEN EDGAR HORACIO {$fecha}.xlsx", ExportadorPedido::nombreArchivo($pedido));

        // Header del Excel: cod cliente, razón social y localidad completados.
        $ruta = ExportadorPedido::xlsx($pedido);
        $h = \PhpOffice\PhpSpreadsheet\IOFactory::load($ruta)->getActiveSheet();
        $this->assertSame('Cod Cliente', $h->getCell('C2')->getValue());
        $this->assertSame('00446', $h->getCell('E2')->getValue());
        $this->assertSame('HANSEN EDGAR HORACIO', $h->getCell('E3')->getValue());
        $this->assertSame('Localidad', $h->getCell('C4')->getValue());
        $this->assertSame('NECOCHEA', $h->getCell('E4')->getValue());

        // Impresión: apaisado + repetir filas 1-7 en cada página.
        $ps = $h->getPageSetup();
        $this->assertSame(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE, $ps->getOrientation());
        $this->assertSame([1, 7], $ps->getRowsToRepeatAtTop());

        @unlink($ruta);
    }

    public function test_descarga_solo_la_ve_el_dueno(): void
    {
        $duenio = $this->cliente('00001');
        $otro = $this->cliente('00002');
        $this->actingAs($duenio);
        $this->producto('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');
        Carrito::vaciar();
        Carrito::agregar('SC1', 1);
        Livewire::test(CarritoPedido::class)->call('confirmar');
        $pedido = Pedido::first();

        // El dueño descarga OK; otro cliente recibe 403.
        $this->actingAs($duenio)->get(route('pedido.excel', $pedido))->assertOk();
        $this->actingAs($otro)->get(route('pedido.excel', $pedido))->assertForbidden();
    }

    public function test_editable_hasta_listo_y_bloqueado_al_subir_a_tango(): void
    {
        $cli = $this->cliente();
        $base = ['cliente_id' => $cli->id, 'cod_client' => $cli->cod_client, 'razon_social' => 'X',
            'dolar' => 1000, 'total' => 1000, 'unidades' => 1];
        $mk = fn (int $n, string $estado, ?string $tango = null) => Pedido::create($base + [
            'numero' => 'P-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'estado' => $estado, 'subido_tango_at' => $tango,
        ]);

        // Editable en todo el flujo HASTA "listo" inclusive.
        $this->assertTrue($mk(1, 'en_espera')->editable());
        $this->assertTrue($mk(2, 'en_armado')->editable());
        $this->assertTrue($mk(3, 'en_chequeo')->editable());
        $this->assertTrue($mk(4, 'listo')->editable());

        // Bloqueado una vez enviado/recibido…
        $this->assertFalse($mk(5, 'enviado')->editable());
        $this->assertFalse($mk(6, 'recibido')->editable());

        // …y bloqueado apenas se sube a Tango, aunque el estado todavía permita editar.
        $this->assertFalse($mk(7, 'listo', '2026-06-18 10:00:00')->editable());
        $this->assertFalse($mk(8, 'en_armado', '2026-06-18 10:00:00')->editable());
    }

    public function test_volver_a_pedir_recarga_el_carrito(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);
        $this->producto('SC1', 'SILICON CASE A06 NEGRO', 'SILICON CASE');
        Carrito::vaciar();
        Carrito::agregar('SC1', 3);
        Livewire::test(CarritoPedido::class)->call('confirmar');
        $this->assertSame(0, Carrito::cantidadTotal());

        Livewire::test(MisPedidos::class)->call('volverAPedir', Pedido::first()->id);
        $this->assertSame(3, Carrito::cantidadTotal());
    }
}

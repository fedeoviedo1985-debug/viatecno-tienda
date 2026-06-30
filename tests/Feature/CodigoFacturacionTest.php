<?php

namespace Tests\Feature;

use App\Livewire\CarritoPedido;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\Atributos;
use App\Support\Carrito;
use Database\Seeders\BumpersCelesteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CodigoFacturacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_codigo_factura_usa_el_propio_o_el_compartido(): void
    {
        $this->assertSame('X1', (new Producto(['codigo' => 'X1']))->codigoFactura());
        $this->assertSame('X1', (new Producto(['codigo' => 'X1C', 'codigo_facturacion' => 'X1']))->codigoFactura());
    }

    public function test_el_pedido_congela_el_codigo_de_facturacion(): void
    {
        $cli = Cliente::create(['cod_client' => '00001', 'razon_social' => 'C', 'cuit' => '2011',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
        $this->actingAs($cli);

        // Celeste: producto web propio, factura con el código del azul (BST16).
        Producto::create(Atributos::derivar('BUMPERS', 'BUMPER TABLET 10 A 11 CELESTE') + [
            'codigo' => 'BST16C', 'codigo_facturacion' => 'BST16', 'descripcion' => 'BUMPER TABLET 10 A 11 CELESTE',
            'rubro' => 'BUMPERS', 'precio_usd' => 2, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);

        Carrito::vaciar();
        Carrito::agregar('BST16C', 3);
        Livewire::test(CarritoPedido::class)->call('confirmar');

        $linea = Pedido::first()->lineas->first();
        $this->assertSame('BST16', $linea->codigo);     // factura como el azul (un solo COD_ARTICU en Tango)
        $this->assertSame('CELESTE', $linea->color);    // pero el pedido guarda el color real elegido
    }

    public function test_seeder_crea_el_celeste_en_el_grupo_del_azul(): void
    {
        $azul = Producto::create(Atributos::derivar('BUMPERS', 'BUMPER TABLET 10 A 11 AZU') + [
            'codigo' => 'BST16', 'descripcion' => 'BUMPER TABLET 10 A 11 AZU', 'rubro' => 'BUMPERS',
            'precio_usd' => 2, 'stock' => 7, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);

        (new BumpersCelesteSeeder())->run();

        $celeste = Producto::where('codigo', 'BST16C')->first();
        $this->assertNotNull($celeste);
        $this->assertSame('BST16', $celeste->codigo_facturacion);   // factura como el azul
        $this->assertSame('Celeste', $celeste->colorLabel());
        $this->assertSame($azul->grupo, $celeste->grupo);           // misma tarjeta que el azul
        $this->assertTrue($celeste->activo);
    }
}

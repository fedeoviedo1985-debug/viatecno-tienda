<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\PedidoLinea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// FASE F — estructura base: split Marcas/Tecnocel por renglón + neto de IVA en Tecnocel.
class FaseFSplitTest extends TestCase
{
    use RefreshDatabase;

    private function pedido(string $estado = 'en_armado'): Pedido
    {
        $cli = Cliente::create(['cod_client' => '00001', 'razon_social' => 'CLIENTE', 'cuit' => '20000000001',
            'cod_vended' => '02', 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);

        return Pedido::create([
            'numero' => 'P-00001', 'cliente_id' => $cli->id, 'cod_client' => '00001', 'razon_social' => 'CLIENTE',
            'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => $estado,
        ]);
    }

    private function linea(Pedido $p, int $cant, int $precio, ?int $marcas = null, int $tecnocel = 0): PedidoLinea
    {
        return $p->lineas()->create([
            'codigo' => 'A'.$cant.$precio, 'descripcion' => 'ART', 'rubro' => 'CABLES',
            'cantidad' => $cant, 'cant_marcas' => $marcas ?? $cant, 'cant_tecnocel' => $tecnocel,
            'precio_usd' => 1, 'precio_pesos' => $precio, 'subtotal' => $cant * $precio,
        ]);
    }

    public function test_por_defecto_todo_va_a_marcas(): void
    {
        $p = $this->pedido();
        $this->linea($p, 10, 1000);   // 10 unidades, $1000 c/u
        $p->load('lineas');

        $this->assertSame('marcas', $p->destino());
        $this->assertSame(10000, $p->totalMarcas());
        $this->assertSame(0, $p->totalTecnocel());
    }

    public function test_split_por_renglon(): void
    {
        $p = $this->pedido();
        $this->linea($p, 10, 1000, marcas: 6, tecnocel: 4);   // 6 con factura, 4 sin
        $p->load('lineas');

        $this->assertSame('split', $p->destino());
        $this->assertSame(6000, $p->totalMarcas());
        $this->assertSame(4000, $p->totalTecnocel());   // sin quitar IVA = mismo precio
    }

    public function test_neto_de_iva_solo_en_tecnocel(): void
    {
        $p = $this->pedido();
        $p->update(['iva_quitado' => 21.00]);
        $this->linea($p, 10, 1210, marcas: 5, tecnocel: 5);   // $1210 c/u (IVA 21 incl)
        $p->load('lineas');

        // Marcas: precio pleno. Tecnocel: neto = 1210 / 1.21 = 1000.
        $this->assertSame(5 * 1210, $p->totalMarcas());
        $this->assertSame(5 * 1000, $p->totalTecnocel());
    }

    public function test_iva_105(): void
    {
        $p = $this->pedido();
        $p->update(['iva_quitado' => 10.50]);
        $this->linea($p, 1, 1105, marcas: 0, tecnocel: 1);
        $p->load('lineas');

        $this->assertSame('tecnocel', $p->destino());
        $this->assertSame(1000, $p->totalTecnocel());   // 1105 / 1.105 = 1000
    }

    public function test_editable_solo_antes_de_subir(): void
    {
        $p = $this->pedido('en_armado');
        $this->assertTrue($p->editable());

        // Editable HASTA "listo" inclusive (decisión de Lucas 2026-06-18).
        $p->update(['estado' => 'listo']);
        $this->assertTrue($p->editable());

        // Una vez ENVIADO ya no se edita…
        $p->update(['estado' => 'enviado']);
        $this->assertFalse($p->editable());

        // …y queda bloqueado apenas se sube a Tango (candado), aun en estado editable.
        $p->update(['estado' => 'en_armado', 'subido_tango_at' => now()]);
        $this->assertFalse($p->editable());
    }
}

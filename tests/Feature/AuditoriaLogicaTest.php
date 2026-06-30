<?php

namespace Tests\Feature;

use App\Livewire\GestionPedidoEditar;
use App\Livewire\GestionPedidos;
use App\Livewire\MisPedidos;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Rma;
use App\Models\User;
use App\Support\Carrito;
use App\Support\Devoluciones;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Fixes de la auditoría de lógica 2026-06-19 (b).
class AuditoriaLogicaTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $desc = 'SILICON CASE A06 NEGRO', float $usd = 2.0): Producto
    {
        $sep = Variante::separar($desc);
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'grupo' => 'SILICON CASE||' . mb_strtoupper($sep['base']),
            'color' => $sep['color'], 'precio_usd' => $usd, 'stock' => 5,
            'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    private function cliente(string $cod = '00001'): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => 'TEST ' . $cod, 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    private function pedido(Cliente $cli, string $estado = 'en_espera'): Pedido
    {
        return Pedido::create([
            'numero' => Pedido::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => $cli->cod_client,
            'razon_social' => $cli->razon_social, 'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => $estado,
        ]);
    }

    /** FIX 1: un pedido ELIMINADO (soft-delete) no debe hacer que se reuse su número. */
    public function test_proximo_numero_no_reusa_el_de_un_pedido_eliminado(): void
    {
        $cli = $this->cliente();
        $p1 = $this->pedido($cli);
        $this->assertSame('P-00001', $p1->numero);

        $p1->delete();   // soft-delete

        // Sin el fix daría 'P-00001' otra vez (max(id) ignora el soft-deleted) → choque unique.
        $this->assertSame('P-00002', Pedido::proximoNumero());

        // Y el alta del próximo pedido NO revienta por unique.
        $p2 = $this->pedido($cli);
        $this->assertSame('P-00002', $p2->numero);
    }

    /** FIX 2: al agregar/editar un renglón en el panel, se conserva el precio_usd (va a Tango). */
    public function test_editar_pedido_conserva_y_setea_precio_usd(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $this->actingAs($dev, 'staff');

        $cli = $this->cliente();
        $this->producto('A1', 'SILICON CASE A06 NEGRO', 2.0);
        $this->producto('B1', 'SILICON CASE A16 NEGRO', 3.5);

        $pedido = $this->pedido($cli);
        $pedido->lineas()->create([
            'codigo' => 'A1', 'descripcion' => 'SILICON CASE A06 NEGRO', 'rubro' => 'SILICON CASE',
            'cantidad' => 1, 'cant_marcas' => 1, 'precio_usd' => 2.0, 'precio_pesos' => 2900, 'subtotal' => 2900,
        ]);

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $pedido])
            ->call('agregar', 'B1')
            ->call('guardar');

        $nueva = $pedido->lineas()->where('codigo', 'B1')->first();
        $this->assertNotNull($nueva);
        $this->assertNotNull($nueva->precio_usd);
        $this->assertEquals(3.5, (float) $nueva->precio_usd);   // tomado del producto, no null

        // El renglón existente conserva su precio_usd.
        $this->assertEquals(2.0, (float) $pedido->lineas()->where('codigo', 'A1')->first()->precio_usd);
    }

    /** FIX 3: "volver a pedir" no recarga productos que ya no son publicables. */
    public function test_volver_a_pedir_omite_no_publicables(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);

        $this->producto('A1', 'SILICON CASE A06 NEGRO', 2.0);             // sigue publicable
        $viejo = $this->producto('X1', 'SILICON CASE A16 NEGRO', 2.0);
        $viejo->update(['activo' => false]);                              // se despublicó

        $pedido = $this->pedido($cli);
        foreach (['A1', 'X1'] as $cod) {
            $pedido->lineas()->create([
                'codigo' => $cod, 'descripcion' => 'x', 'rubro' => 'SILICON CASE',
                'cantidad' => 2, 'precio_usd' => 2.0, 'precio_pesos' => 2900, 'subtotal' => 5800,
            ]);
        }

        Carrito::vaciar();
        Livewire::test(MisPedidos::class)->call('volverAPedir', $pedido->id);

        $cods = Carrito::lineas()->map(fn ($l) => $l['producto']->codigo)->all();
        $this->assertContains('A1', $cods);
        $this->assertNotContains('X1', $cods);
        $this->assertNotNull(session('aviso_recompra'));
    }

    /** DECISIÓN: el vendedor puede cancelar pedidos de SU cartera, no de otra. */
    public function test_vendedor_cancela_su_cartera_no_la_ajena(): void
    {
        $vend = User::create(['name' => 'V', 'email' => 'v@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('x')]);
        $this->actingAs($vend, 'staff');

        $mio = Cliente::create(['cod_client' => '00010', 'razon_social' => 'MIO', 'cuit' => '20304050607', 'cod_vended' => '09', 'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
        $ajeno = Cliente::create(['cod_client' => '00020', 'razon_social' => 'AJENO', 'cuit' => '20304050607', 'cod_vended' => '02', 'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);

        $pMio = $this->pedido($mio, 'en_armado');
        $pAjeno = $this->pedido($ajeno, 'en_armado');

        Livewire::test(GestionPedidos::class)
            ->call('abrirCancelar', $pMio->id)
            ->set('motivoCancel', 'el cliente se arrepintió')
            ->call('cancelar');
        $this->assertTrue($pMio->fresh()->cancelado());
        $this->assertSame('vendedor', $pMio->fresh()->cancelado_por);

        Livewire::test(GestionPedidos::class)->call('abrirCancelar', $pAjeno->id)->assertForbidden();
        $this->assertFalse($pAjeno->fresh()->cancelado());
    }

    /** DECISIÓN: al editar, si el pedido baja del mínimo del cupón, se quita y se devuelve el uso. */
    public function test_editar_pedido_quita_cupon_bajo_minimo_y_devuelve_uso(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $this->actingAs($dev, 'staff');
        $cli = $this->cliente();

        $cupon = Cupon::create(['codigo' => 'C30', 'porcentaje' => 10, 'envio_gratis' => false, 'monto_minimo' => 3000, 'usos_max' => null, 'usos' => 1, 'activo' => true]);
        $pedido = $this->pedido($cli);
        $pedido->update(['cupon_codigo' => 'C30', 'descuento' => 400, 'descuento_porcentaje' => 10, 'total' => 3600]);
        foreach ([0, 1] as $i) {
            $pedido->lineas()->create(['codigo' => "L$i", 'descripcion' => 'x', 'rubro' => 'R', 'cantidad' => 1, 'cant_marcas' => 1, 'precio_usd' => 1.0, 'precio_pesos' => 2000, 'subtotal' => 2000]);
        }

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $pedido])
            ->call('quitar', 1)        // queda una línea = 2000 < 3000
            ->call('guardar');

        $pedido->refresh();
        $this->assertNull($pedido->cupon_codigo);
        $this->assertSame(0, (int) $pedido->descuento);
        $this->assertSame(2000, $pedido->total);
        $this->assertSame(0, $cupon->fresh()->usos);   // uso devuelto
    }

    /** DECISIÓN: si sigue por encima del mínimo, el % del cupón se recalcula sobre el nuevo total. */
    public function test_editar_pedido_recalcula_porcentaje_del_cupon(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'dev2@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $this->actingAs($dev, 'staff');
        $cli = $this->cliente();

        $cupon = Cupon::create(['codigo' => 'C10', 'porcentaje' => 10, 'envio_gratis' => false, 'monto_minimo' => 1500, 'usos_max' => null, 'usos' => 1, 'activo' => true]);
        $pedido = $this->pedido($cli);
        $pedido->update(['cupon_codigo' => 'C10', 'descuento' => 400, 'descuento_porcentaje' => 10, 'total' => 3600]);
        foreach ([0, 1] as $i) {
            $pedido->lineas()->create(['codigo' => "L$i", 'descripcion' => 'x', 'rubro' => 'R', 'cantidad' => 1, 'cant_marcas' => 1, 'precio_usd' => 1.0, 'precio_pesos' => 2000, 'subtotal' => 2000]);
        }

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $pedido])
            ->call('quitar', 1)        // queda 2000 ≥ 1500
            ->call('guardar');

        $pedido->refresh();
        $this->assertSame('C10', $pedido->cupon_codigo);
        $this->assertSame(200, (int) $pedido->descuento);   // 10% de 2000
        $this->assertSame(1800, $pedido->total);
        $this->assertSame(1, $cupon->fresh()->usos);        // sigue tomado
    }

    /** DECISIÓN: un reclamo resuelto por REEMPLAZO no consume cupo (conserva garantía); la NC sí. */
    public function test_rma_reemplazo_no_consume_cupo_pero_nc_si(): void
    {
        $cli = $this->cliente();
        $mk = function (string $estado, ?string $resol, float $cant) use ($cli) {
            $r = Rma::create(['numero' => 'R-' . uniqid(), 'cliente_id' => $cli->id, 'cod_client' => $cli->cod_client,
                'empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => '0001', 'estado' => $estado]);
            $r->lineas()->create(['cod_articu' => 'A1', 'cantidad' => $cant, 'resolucion_final' => $resol]);
        };

        $reclamable = fn () => Devoluciones::cantidadReclamable('marcas', 'FAC', '0001', 'A1', 5.0);

        $this->assertSame(5.0, $reclamable());           // nada reclamado
        $mk('resuelta', 'reemplazo', 2);
        $this->assertSame(5.0, $reclamable());           // reemplazo NO consume
        $mk('resuelta', 'nota_credito', 2);
        $this->assertSame(3.0, $reclamable());           // NC consume 2
        $mk('solicitada', null, 1);
        $this->assertSame(2.0, $reclamable());           // abierto reserva 1
    }

    /** Cimiento de la vigencia 48 hs: el staff marca/desmarca el pago. */
    public function test_staff_marca_y_desmarca_pedido_pagado(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'devp@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $this->actingAs($dev, 'staff');
        $pedido = $this->pedido($this->cliente());

        $this->assertFalse($pedido->pagado());

        Livewire::test(GestionPedidos::class)->call('togglePagado', $pedido->id);
        $pedido->refresh();
        $this->assertTrue($pedido->pagado());
        $this->assertSame('dev', $pedido->pagado_por);

        Livewire::test(GestionPedidos::class)->call('togglePagado', $pedido->id);
        $this->assertFalse($pedido->fresh()->pagado());
    }

    public function test_vendedor_no_marca_pagado_de_cartera_ajena(): void
    {
        $vend = User::create(['name' => 'V', 'email' => 'vp@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('x')]);
        $this->actingAs($vend, 'staff');
        $ajeno = Cliente::create(['cod_client' => '00077', 'razon_social' => 'AJENO', 'cuit' => '20304050607', 'cod_vended' => '02', 'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
        $pedido = $this->pedido($ajeno);

        Livewire::test(GestionPedidos::class)->call('togglePagado', $pedido->id)->assertForbidden();
        $this->assertFalse($pedido->fresh()->pagado());
    }
}

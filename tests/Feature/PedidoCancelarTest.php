<?php

namespace Tests\Feature;

use App\Livewire\CarruselesHome;
use App\Livewire\GestionPedidos;
use App\Livewire\MisPedidos;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Cancelación (deja rastro) y eliminación (soft-delete, solo basura) de pedidos.
class PedidoCancelarTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function vendedor(): User
    {
        return User::create(['name' => 'V', 'email' => 'v@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('x')]);
    }

    private function cliente(string $cod = '00001'): Cliente
    {
        return Cliente::create([
            'cod_client' => $cod, 'razon_social' => 'TEST ' . $cod, 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    private function pedido(string $estado = 'en_espera', ?Cliente $cli = null): Pedido
    {
        $cli ??= $this->cliente();
        return Pedido::create([
            'numero' => Pedido::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => $cli->cod_client,
            'razon_social' => $cli->razon_social, 'dolar' => 1000, 'total' => 0, 'unidades' => 0, 'estado' => $estado,
        ]);
    }

    // ---- Panel (Dev) ----

    public function test_dev_cancela_con_motivo_y_deja_rastro(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $pedido = $this->pedido('en_armado');

        Livewire::test(GestionPedidos::class)
            ->call('abrirCancelar', $pedido->id)
            ->set('motivoCancel', 'el cliente se arrepintió')
            ->call('cancelar');

        $pedido->refresh();
        $this->assertTrue($pedido->cancelado());
        $this->assertSame('dev', $pedido->cancelado_por);
        $this->assertSame('el cliente se arrepintió', $pedido->cancelado_motivo);
        // Conserva el estado real del flujo donde fue cancelado.
        $this->assertSame('en_armado', $pedido->estado);
    }

    public function test_cancelar_requiere_motivo(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $pedido = $this->pedido();

        Livewire::test(GestionPedidos::class)
            ->call('abrirCancelar', $pedido->id)
            ->set('motivoCancel', '')
            ->call('cancelar')
            ->assertHasErrors('motivoCancel');

        $this->assertFalse($pedido->fresh()->cancelado());
    }

    public function test_pedido_en_tango_se_puede_cancelar(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $pedido = $this->pedido('listo');
        $pedido->update(['subido_tango_at' => now(), 'tango_nro_marcas' => ' 0000500001']);

        Livewire::test(GestionPedidos::class)
            ->call('abrirCancelar', $pedido->id)
            ->set('motivoCancel', 'anulado también en Tango')
            ->call('cancelar');

        $this->assertTrue($pedido->fresh()->cancelado());
    }

    public function test_vendedor_no_puede_cancelar(): void
    {
        $this->actingAs($this->vendedor(), 'staff');
        $pedido = $this->pedido();

        Livewire::test(GestionPedidos::class)->call('abrirCancelar', $pedido->id)->assertForbidden();
        Livewire::test(GestionPedidos::class)->call('cancelar')->assertForbidden();
        $this->assertFalse($pedido->fresh()->cancelado());
    }

    public function test_pedido_cancelado_no_avanza_ni_es_editable(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $pedido = $this->pedido('en_armado');
        $pedido->cancelar('dev', 'x');

        $this->assertFalse($pedido->editable());

        Livewire::test(GestionPedidos::class)->call('avanzar', $pedido->id);
        $this->assertSame('en_armado', $pedido->fresh()->estado);   // no avanzó
    }

    public function test_cancelar_devuelve_el_uso_del_cupon(): void
    {
        $cupon = Cupon::create([
            'codigo' => 'PROMO10', 'porcentaje' => 10, 'envio_gratis' => false,
            'monto_minimo' => 0, 'usos_max' => null, 'usos' => 1, 'activo' => true,
        ]);
        $pedido = $this->pedido();
        $pedido->update(['cupon_codigo' => 'PROMO10']);

        $pedido->cancelar('dev', 'caído');

        $this->assertSame(0, $cupon->fresh()->usos);
    }

    // ---- Eliminar (soft-delete) ----

    public function test_dev_elimina_es_soft_delete(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $pedido = $this->pedido();

        Livewire::test(GestionPedidos::class)->call('eliminar', $pedido->id);

        $this->assertSoftDeleted('pedidos', ['id' => $pedido->id]);
        $this->assertNull(Pedido::find($pedido->id));                 // fuera del listado
        $this->assertNotNull(Pedido::withTrashed()->find($pedido->id)); // recuperable
    }

    public function test_vendedor_no_puede_eliminar(): void
    {
        $this->actingAs($this->vendedor(), 'staff');
        $pedido = $this->pedido();

        Livewire::test(GestionPedidos::class)->call('eliminar', $pedido->id)->assertForbidden();
        $this->assertNotSoftDeleted('pedidos', ['id' => $pedido->id]);
    }

    // ---- Cliente (Mis pedidos) ----

    public function test_cliente_cancela_su_pedido_en_espera(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);
        $pedido = $this->pedido('en_espera', $cli);

        Livewire::test(MisPedidos::class)->call('cancelar', $pedido->id);

        $pedido->refresh();
        $this->assertTrue($pedido->cancelado());
        $this->assertSame('cliente', $pedido->cancelado_por);
    }

    public function test_cliente_no_cancela_si_no_esta_en_espera(): void
    {
        $cli = $this->cliente();
        $this->actingAs($cli);
        $pedido = $this->pedido('en_armado', $cli);

        Livewire::test(MisPedidos::class)->call('cancelar', $pedido->id);

        $this->assertFalse($pedido->fresh()->cancelado());
    }

    public function test_cliente_no_cancela_pedido_de_otro(): void
    {
        $otro = $this->cliente('00002');
        $pedidoAjeno = $this->pedido('en_espera', $otro);

        $this->actingAs($this->cliente('00001'));
        Livewire::test(MisPedidos::class)->call('cancelar', $pedidoAjeno->id);

        $this->assertFalse($pedidoAjeno->fresh()->cancelado());
    }

    // ---- Ranking de la home excluye cancelados ----

    public function test_pedido_cancelado_no_cuenta_en_mas_pedidos(): void
    {
        $sep = Variante::separar('SILICON CASE A06 NEGRO');
        Producto::create([
            'codigo' => 'A1', 'descripcion' => 'SILICON CASE A06 NEGRO', 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'grupo' => 'SILICON CASE||SILICON CASE A06', 'color' => $sep['color'],
            'precio_usd' => 2.0, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
        $pedido = $this->pedido('en_espera');
        $pedido->lineas()->create([
            'codigo' => 'A1', 'descripcion' => 'SILICON CASE A06 NEGRO', 'rubro' => 'SILICON CASE',
            'cantidad' => 4, 'precio_usd' => 2.0, 'precio_pesos' => 2000, 'subtotal' => 8000,
        ]);

        $antes = Livewire::test(CarruselesHome::class)->viewData('masVendidos');
        $this->assertTrue($antes->isNotEmpty());

        $pedido->cancelar('dev', 'caído');

        $despues = Livewire::test(CarruselesHome::class)->viewData('masVendidos');
        $this->assertTrue($despues->isEmpty());
    }
}

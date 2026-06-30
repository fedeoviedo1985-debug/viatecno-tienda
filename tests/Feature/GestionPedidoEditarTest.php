<?php

namespace Tests\Feature;

use App\Livewire\GestionPedidoEditar;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// FASE F · Pieza 3 — editar el pedido y armar el split Marcas/Tecnocel.
class GestionPedidoEditarTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function vendedor(): User
    {
        return User::create(['name' => 'Vend', 'email' => 'v@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '02', 'password' => Hash::make('x')]);
    }

    private function pedido(string $estado = 'en_armado'): Pedido
    {
        $cli = Cliente::create(['cod_client' => '00001', 'razon_social' => 'TEST', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
        $p = Pedido::create(['numero' => 'P-00001', 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'TEST', 'dolar' => 1000, 'total' => 10000, 'unidades' => 10, 'estado' => $estado]);
        $p->lineas()->create(['codigo' => 'CAB01', 'descripcion' => 'CABLE', 'rubro' => 'CABLES',
            'cantidad' => 10, 'precio_usd' => 1, 'precio_pesos' => 1000, 'subtotal' => 10000]);

        return $p;
    }

    public function test_solo_dev_entra_a_editar(): void
    {
        $this->actingAs($this->vendedor(), 'staff');
        Livewire::test(GestionPedidoEditar::class, ['pedido' => $this->pedido()])
            ->assertStatus(403);
    }

    public function test_no_editable_si_ya_se_subio_a_tango(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido('en_armado');
        $p->update(['subido_tango_at' => now()]);

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])->assertStatus(403);
    }

    public function test_arma_split_y_guarda(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->set('lineas.0.marcas', 6)          // 6 con factura, 4 sin
            ->call('guardar');

        $l = $p->fresh()->lineas->first();
        $this->assertSame(6, $l->cant_marcas);
        $this->assertSame(4, $l->cant_tecnocel);
        $this->assertSame('split', $p->fresh()->destino());
    }

    public function test_neto_de_iva_solo_en_tecnocel(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();
        // precio 1000 -> lo subo a 1210 para que el neto 21% dé 1000 redondo.
        $p->lineas()->update(['precio_pesos' => 1210]);

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->set('ivaQuitado', '21')
            ->set('lineas.0.marcas', 5)          // 5 Marcas (1210) + 5 Tecnocel (1000 neto)
            ->call('guardar');

        $p->refresh();
        $this->assertSame('21.00', (string) $p->iva_quitado);
        $this->assertSame(5 * 1210 + 5 * 1000, $p->total);
    }

    public function test_iva_custom_se_guarda(): void
    {
        // Modo 'custom' con un % arreglado (ej. 5%). precio 1050 -> neto 5% = 1000.
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();
        $p->lineas()->update(['precio_pesos' => 1050]);

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->set('ivaQuitado', 'custom')
            ->set('ivaCustom', '5')
            ->set('lineas.0.marcas', 5)          // 5 Marcas (1050) + 5 Tecnocel (1000 neto)
            ->call('guardar');

        $p->refresh();
        $this->assertSame('5.00', (string) $p->iva_quitado);
        $this->assertSame(5 * 1050 + 5 * 1000, $p->total);
    }

    public function test_iva_custom_reabre_en_modo_custom(): void
    {
        // Un pedido guardado con un valor que NO es preset (7) debe reabrir como 'custom'.
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();
        $p->update(['iva_quitado' => 7]);

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->assertSet('ivaQuitado', 'custom')
            ->assertSet('ivaCustom', '7');
    }

    public function test_default_es_igual_que_marcas(): void
    {
        // Sin quita: Tecnocel sale al MISMO precio que Marcas.
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();
        $p->lineas()->update(['precio_pesos' => 1000]);

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->set('lineas.0.marcas', 4)          // 4 Marcas + 6 Tecnocel, sin quita
            ->call('guardar');

        $p->refresh();
        $this->assertNull($p->iva_quitado);
        $this->assertSame(10 * 1000, $p->total);   // 10 unidades al mismo precio
    }

    public function test_clampea_marcas_al_total(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->set('lineas.0.marcas', 99)         // más que la cantidad (10)
            ->assertSet('lineas.0.marcas', 10);
    }

    public function test_agregar_y_quitar_renglon(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();
        Producto::create(['codigo' => 'NUEVO1', 'descripcion' => 'AURICULAR', 'rubro' => 'AURICULARES',
            'precio_usd' => 2, 'activo' => true, 'disponibilidad' => 'disponible']);

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->set('buscar', 'AURICULAR')
            ->call('agregar', 'NUEVO1')
            ->assertCount('lineas', 2)
            ->call('quitar', 0)
            ->assertCount('lineas', 1);
    }

    public function test_busqueda_es_en_vivo_y_muestra_preview(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();
        Producto::create(['codigo' => 'V-A06', 'descripcion' => 'VIDRIO 9D SAMSUNG A06', 'rubro' => 'VIDRIOS',
            'precio_usd' => 1, 'activo' => true, 'disponibilidad' => 'disponible']);

        $c = Livewire::test(GestionPedidoEditar::class, ['pedido' => $p]);

        // (1) El input debe tener el binding EN VIVO (sin depender de Enter).
        $c->assertSeeHtml('wire:model.live.debounce.300ms="buscar"');

        // (2) Al escribir, el preview debe aparecer en el render (sin acción extra).
        $c->set('buscar', 'A06')->assertSee('V-A06');
    }

    public function test_no_guarda_pedido_vacio(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->pedido();

        Livewire::test(GestionPedidoEditar::class, ['pedido' => $p])
            ->set('lineas.0.cantidad', 0)        // sin renglones con cantidad
            ->call('guardar')
            ->assertHasErrors('lineas');

        $this->assertSame(1, $p->fresh()->lineas()->count());   // no tocó nada
    }
}

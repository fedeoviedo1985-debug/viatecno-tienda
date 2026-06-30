<?php

namespace Tests\Feature;

use App\Livewire\GestionPrecios;
use App\Models\AjustePrecio;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GestionPreciosTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function vendedor(): User
    {
        return User::create(['name' => 'V', 'email' => 'v@t.com', 'rol' => 'vendedor', 'cod_vended' => '02', 'password' => Hash::make('x')]);
    }

    private function prod(string $cod, string $cat, float $usd): Producto
    {
        return Producto::create(['codigo' => $cod, 'descripcion' => "ART $cod", 'rubro' => 'X', 'categoria' => $cat, 'precio_usd' => $usd]);
    }

    public function test_solo_con_permiso_de_productos_entra(): void
    {
        $this->actingAs($this->vendedor(), 'staff');
        Livewire::test(GestionPrecios::class)->assertStatus(403);
    }

    public function test_subir_todo_aplica_y_registra(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $a = $this->prod('A1', 'fundas', 1.0);
        $b = $this->prod('B1', 'cables', 2.0);

        Livewire::test(GestionPrecios::class)
            ->set('alcance', 'todo')->set('direccion', 'subir')->set('porcentaje', '10')
            ->call('aplicar');

        $this->assertEqualsWithDelta(1.1, (float) $a->fresh()->precio_usd, 0.0001);
        $this->assertEqualsWithDelta(2.2, (float) $b->fresh()->precio_usd, 0.0001);
        $this->assertTrue($a->fresh()->precio_fijado);   // web maestro: el sync no lo pisa
        $aj = AjustePrecio::first();
        $this->assertSame('10.00', (string) $aj->porcentaje);
        $this->assertSame(2, $aj->cantidad);
        $this->assertSame(2, $aj->items()->count());
    }

    public function test_bajar_categoria_solo_afecta_esa(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $funda = $this->prod('F1', 'fundas', 10.0);
        $cable = $this->prod('C1', 'cables', 10.0);

        Livewire::test(GestionPrecios::class)
            ->set('alcance', 'categoria')->set('categoria', 'fundas')
            ->set('direccion', 'bajar')->set('porcentaje', '20')
            ->call('aplicar');

        $this->assertEqualsWithDelta(8.0, (float) $funda->fresh()->precio_usd, 0.0001);   // -20%
        $this->assertEqualsWithDelta(10.0, (float) $cable->fresh()->precio_usd, 0.0001);   // intacto
    }

    public function test_seleccion_solo_afecta_los_elegidos(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $x = $this->prod('X1', 'fundas', 5.0);
        $y = $this->prod('Y1', 'fundas', 5.0);

        Livewire::test(GestionPrecios::class)
            ->set('alcance', 'seleccion')->set('seleccion', ['X1'])
            ->set('direccion', 'subir')->set('porcentaje', '100')
            ->call('aplicar');

        $this->assertEqualsWithDelta(10.0, (float) $x->fresh()->precio_usd, 0.0001);
        $this->assertEqualsWithDelta(5.0, (float) $y->fresh()->precio_usd, 0.0001);
    }

    public function test_revertir_restaura_precios(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $a = $this->prod('A1', 'fundas', 1.0);

        Livewire::test(GestionPrecios::class)
            ->set('alcance', 'todo')->set('direccion', 'subir')->set('porcentaje', '50')
            ->call('aplicar');
        $this->assertEqualsWithDelta(1.5, (float) $a->fresh()->precio_usd, 0.0001);

        $aj = AjustePrecio::first();
        Livewire::test(GestionPrecios::class)->call('revertir', $aj->id);

        $this->assertEqualsWithDelta(1.0, (float) $a->fresh()->precio_usd, 0.0001);
        $this->assertTrue($aj->fresh()->revertido);
    }

    public function test_la_pagina_completa_carga_para_dev(): void
    {
        // Ruta real + layout + nav (no solo el componente aislado).
        $this->actingAs($this->dev(), 'staff');
        $this->get(route('gestion.precios'))
            ->assertOk()
            ->assertSee('Modificador de precios')
            ->assertSee('Todo el catálogo');
    }

    public function test_vendedor_no_accede_a_la_ruta(): void
    {
        $this->actingAs($this->vendedor(), 'staff');
        $this->get(route('gestion.precios'))->assertForbidden();
    }

    public function test_porcentaje_invalido_no_aplica(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $a = $this->prod('A1', 'fundas', 1.0);

        // Bajar 100% dejaría el precio en 0 → rechazado.
        Livewire::test(GestionPrecios::class)
            ->set('alcance', 'todo')->set('direccion', 'bajar')->set('porcentaje', '100')
            ->call('aplicar')
            ->assertHasErrors('porcentaje');

        $this->assertEqualsWithDelta(1.0, (float) $a->fresh()->precio_usd, 0.0001);
        $this->assertSame(0, AjustePrecio::count());
    }
}

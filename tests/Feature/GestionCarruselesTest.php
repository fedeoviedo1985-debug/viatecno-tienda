<?php

namespace Tests\Feature;

use App\Livewire\GestionCarruseles;
use App\Models\Producto;
use App\Models\User;
use App\Support\Ajustes;
use App\Support\Carruseles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GestionCarruselesTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "c{$n}@t.com", 'rol' => $rol,
            'activo' => true, 'debe_cambiar_clave' => false, 'password' => Hash::make('x')]);
    }

    private function prod(string $cod): Producto
    {
        return Producto::create(['codigo' => $cod, 'descripcion' => 'X', 'rubro' => 'SILICON CASE',
            'grupo' => 'G', 'precio_usd' => 10, 'stock' => 1, 'disponibilidad' => 'disponible', 'activo' => true]);
    }

    public function test_ceo_accede_y_vendedor_no(): void
    {
        $this->actingAs($this->staff('ceo'), 'staff');
        Livewire::test(GestionCarruseles::class)->assertOk();

        $this->actingAs($this->staff('vendedor'), 'staff');
        Livewire::test(GestionCarruseles::class)->assertForbidden();
    }

    public function test_guardar_apaga_un_carrusel(): void
    {
        $this->actingAs($this->staff('dev'), 'staff');
        Livewire::test(GestionCarruseles::class)->set('destacadosActivo', false)->call('guardar')->assertHasNoErrors();

        Ajustes::olvidar();
        $this->assertFalse(Carruseles::activo('destacados'));
        $this->assertTrue(Carruseles::activo('ofertas'));   // los demás siguen
    }

    public function test_asignar_flag_y_precio_de_oferta(): void
    {
        $this->actingAs($this->staff('ceo'), 'staff');
        $p = $this->prod('A1');

        $t = Livewire::test(GestionCarruseles::class);
        $t->call('toggleFlag', $p->id, 'oferta');
        $this->assertTrue($p->fresh()->oferta);

        $t->call('setPrecioOferta', $p->id, 6);
        $this->assertSame('6.0000', (string) $p->fresh()->precio_oferta_usd);

        $t->call('setPrecioOferta', $p->id, '');   // vaciar = sin oferta
        $this->assertNull($p->fresh()->precio_oferta_usd);
    }

    public function test_precio_vigente_usa_la_oferta(): void
    {
        $p = $this->prod('A2');
        $this->assertFalse($p->enOferta());
        $this->assertSame(10.0, $p->precioVigenteUsd());

        $p->update(['precio_oferta_usd' => 6]);
        $this->assertTrue($p->fresh()->enOferta());
        $this->assertSame(6.0, $p->fresh()->precioVigenteUsd());

        $p->update(['precio_oferta_usd' => 20]);   // no es oferta si no es menor
        $this->assertFalse($p->fresh()->enOferta());
    }
}

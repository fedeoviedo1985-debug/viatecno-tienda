<?php

namespace Tests\Feature;

use App\Livewire\GestionSugerencias;
use App\Livewire\Sugerir;
use App\Models\Cliente;
use App\Models\Sugerencia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SugerenciasTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod, string $codVended): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => "CLI {$cod}", 'cuit' => '20'.$cod,
            'cod_vended' => $codVended, 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
    }

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "s{$n}@t.com", 'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);
    }

    public function test_cliente_envia_sugerencia(): void
    {
        $cli = $this->cliente('00001', '02');
        Livewire::actingAs($cli);

        Livewire::test(Sugerir::class)
            ->set('texto', 'Cargadores de 65W')
            ->call('enviar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('sugerencias', ['cod_client' => '00001', 'cod_vended' => '02', 'texto' => 'Cargadores de 65W']);
    }

    public function test_vendedor_ve_solo_las_de_sus_clientes(): void
    {
        Sugerencia::create(['cliente_id' => $this->cliente('00010', '02')->id, 'cod_client' => '00010', 'razon_social' => 'MIA', 'cod_vended' => '02', 'texto' => 'PEDIDO DEL DOS']);
        Sugerencia::create(['cliente_id' => $this->cliente('00020', '10')->id, 'cod_client' => '00020', 'razon_social' => 'AJENA', 'cod_vended' => '10', 'texto' => 'PEDIDO DEL DIEZ']);

        $this->actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(GestionSugerencias::class)
            ->assertSee('PEDIDO DEL DOS')
            ->assertDontSee('PEDIDO DEL DIEZ');
    }

    public function test_vendedor_no_marca_atendida_ajena(): void
    {
        $s = Sugerencia::create(['cliente_id' => $this->cliente('00020', '10')->id, 'cod_client' => '00020', 'razon_social' => 'A', 'cod_vended' => '10', 'texto' => 'X']);

        $this->actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(GestionSugerencias::class)->call('toggleAtendida', $s->id)->assertForbidden();
    }
}

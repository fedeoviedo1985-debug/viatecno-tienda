<?php

namespace Tests\Feature;

use App\Livewire\GestionClientes;
use App\Models\Cliente;
use App\Models\Rma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Reasignar la cartera de un vendedor (Dev) + filtro de clientes huérfanos.
class ReasignarCarteraTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function vendedor(string $cod, bool $activo = true): User
    {
        return User::create(['name' => "Vend $cod", 'email' => "v$cod@tecnocel.com.ar", 'rol' => 'vendedor',
            'cod_vended' => $cod, 'activo' => $activo, 'password' => Hash::make('x')]);
    }

    private function cliente(string $cod, ?string $vend): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => "C $cod", 'cuit' => '20304050607',
            'cod_vended' => $vend, 'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
    }

    public function test_dev_reasigna_toda_la_cartera_y_arrastra_rmas(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $this->vendedor('02');   // destino activo

        $c1 = $this->cliente('00001', '09');
        $c2 = $this->cliente('00002', '09');
        Rma::create(['numero' => 'R-1', 'cliente_id' => $c1->id, 'cod_client' => '00001', 'cod_vended' => '09',
            'empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => '1', 'estado' => 'solicitada']);

        Livewire::test(GestionClientes::class)
            ->set('reOrigen', '09')->set('reDestino', '02')->call('reasignarCartera');

        $this->assertSame('02', $c1->fresh()->cod_vended);
        $this->assertTrue($c1->fresh()->cod_vended_fijado);
        $this->assertSame('02', $c2->fresh()->cod_vended);
        $this->assertSame('02', Rma::first()->cod_vended);   // el RMA siguió a la cartera
    }

    public function test_destino_debe_ser_vendedor_activo(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $this->vendedor('02', activo: false);   // inactivo → no vale de destino
        $c = $this->cliente('00001', '09');

        Livewire::test(GestionClientes::class)
            ->set('reOrigen', '09')->set('reDestino', '02')->call('reasignarCartera')
            ->assertHasErrors('reDestino');

        $this->assertSame('09', $c->fresh()->cod_vended);   // no cambió
    }

    public function test_vendedor_no_puede_reasignar(): void
    {
        $this->actingAs($this->vendedor('09'), 'staff');
        $this->cliente('00001', '09');

        Livewire::test(GestionClientes::class)
            ->set('reOrigen', '09')->set('reDestino', '02')->call('reasignarCartera')
            ->assertForbidden();
    }

    public function test_filtro_sin_vendedor_activo(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $this->vendedor('02');             // activo
        $this->cliente('00001', '02');     // tiene vendedor activo
        $this->cliente('00002', '99');     // cod_vended sin vendedor activo
        $this->cliente('00003', null);     // sin vendedor

        $cods = Livewire::test(GestionClientes::class)
            ->set('filtro', 'sin_vendedor')
            ->viewData('clientes')->pluck('cod_client')->all();

        $this->assertContains('00002', $cods);
        $this->assertContains('00003', $cods);
        $this->assertNotContains('00001', $cods);
    }
}

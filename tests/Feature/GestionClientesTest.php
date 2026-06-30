<?php

namespace Tests\Feature;

use App\Livewire\GestionClientes;
use App\Models\Cliente;
use App\Models\User;
use Database\Seeders\ClienteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GestionClientesTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function cliente(string $cod = '01234', array $extra = []): Cliente
    {
        return Cliente::create(array_merge([
            'cod_client'         => $cod,
            'razon_social'       => 'CLIENTE DE PRUEBA SRL',
            'localidad'          => 'MAR DEL PLATA',
            'cuit'               => '20304050607',
            'password'           => Hash::make('20304050607'),
            'debe_cambiar_clave' => true,
            'autorizado_web'     => true,
            'habilitado'         => true,
        ], $extra));
    }

    public function test_requiere_staff(): void
    {
        $this->get(route('gestion.clientes'))->assertRedirect(route('gestion.login'));
    }

    public function test_toggle_bloquea_y_rehabilita_el_acceso(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $c = $this->cliente();

        Livewire::test(GestionClientes::class)->call('toggleAcceso', $c->id);
        $this->assertFalse($c->fresh()->autorizado_web);   // queda bloqueado

        Livewire::test(GestionClientes::class)->call('toggleAcceso', $c->id);
        $this->assertTrue($c->fresh()->autorizado_web);     // y se rehabilita
    }

    public function test_resetear_clave_vuelve_al_cuit_y_fuerza_cambio(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $c = $this->cliente('01234');
        $c->forceFill(['password' => 'YaLaCambie123', 'debe_cambiar_clave' => false])->save();   // ya había cambiado

        Livewire::test(GestionClientes::class)->call('resetearClave', $c->id)->assertDispatched('clave-reseteada');

        $c->refresh();
        $this->assertTrue(Hash::check('20304050607', $c->password));    // vuelve al CUIT (inicial)
        $this->assertTrue((bool) $c->debe_cambiar_clave);               // forzado a cambiarla
        $this->assertFalse(Hash::check('YaLaCambie123', $c->password)); // la vieja ya no sirve
    }

    public function test_vendedor_resetea_solo_sus_clientes(): void
    {
        $vend = User::create(['name' => 'V', 'email' => 'v@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('x')]);
        $this->actingAs($vend, 'staff');
        $propio = $this->cliente('01111', ['cod_vended' => '09', 'debe_cambiar_clave' => false]);
        $ajeno  = $this->cliente('02222', ['cod_vended' => '10', 'debe_cambiar_clave' => false]);

        Livewire::test(GestionClientes::class)->call('resetearClave', $propio->id);
        $this->assertTrue((bool) $propio->fresh()->debe_cambiar_clave);   // su cliente: OK

        Livewire::test(GestionClientes::class)->call('resetearClave', $ajeno->id)->assertStatus(403);
        $this->assertFalse((bool) $ajeno->fresh()->debe_cambiar_clave);   // cliente ajeno: no lo tocó
    }

    public function test_filtros_y_busqueda(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $this->cliente('01000', ['razon_social' => 'KIOSCO LOPEZ', 'autorizado_web' => true]);
        $this->cliente('02000', ['razon_social' => 'DISTRIBUIDORA SUR', 'autorizado_web' => false]);

        // Filtro: solo bloqueados.
        Livewire::test(GestionClientes::class)
            ->set('filtro', 'deshabilitados')
            ->assertSee('DISTRIBUIDORA SUR')
            ->assertDontSee('KIOSCO LOPEZ');

        // Búsqueda por razón social.
        Livewire::test(GestionClientes::class)
            ->set('busqueda', 'KIOSCO')
            ->assertSee('KIOSCO LOPEZ')
            ->assertDontSee('DISTRIBUIDORA SUR');
    }

    public function test_reseed_no_rehabilita_un_cliente_bloqueado_a_mano(): void
    {
        // La web es el maestro del portón: si la empresa bloqueó a un cliente,
        // un re-seed del padrón de Tango NO debe volver a habilitarlo.
        $ruta = database_path('seeders/data/clientes.json');
        if (! is_file($ruta)) {
            $this->markTestSkipped('clientes.json no presente (PII gitignored).');
        }

        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta));
        $items = json_decode($crudo, true);
        $primero = collect($items)->first(fn ($i) => trim($i['cod_client'] ?? '') !== '' && preg_replace('/\D/', '', $i['cuit'] ?? '') !== '');
        $this->assertNotNull($primero, 'clientes.json sin entradas válidas.');

        // Cliente existente, bloqueado a mano desde el panel.
        $c = $this->cliente(trim($primero['cod_client']), [
            'cuit'           => preg_replace('/\D/', '', $primero['cuit']),
            'autorizado_web' => false,
        ]);

        $this->seed(ClienteSeeder::class);

        $this->assertFalse($c->fresh()->autorizado_web, 'el re-seed pisó el bloqueo manual');
    }
}

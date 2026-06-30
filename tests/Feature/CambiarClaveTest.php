<?php

namespace Tests\Feature;

use App\Http\Middleware\AsegurarClaveCambiada;
use App\Livewire\Auth\CambiarClave;
use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CambiarClaveTest extends TestCase
{
    use RefreshDatabase;

    private function clientePrimerIngreso(): Cliente
    {
        return Cliente::create([
            'cod_client' => '88888', 'razon_social' => 'C', 'cuit' => '20111111118',
            'password' => '20111111118', 'debe_cambiar_clave' => true,
            'autorizado_web' => true, 'habilitado' => true,
        ]);
    }

    /**
     * REGRESIÓN: el middleware NO debe redirigir las requests de Livewire
     * (/livewire/update); si lo hacía, el form de cambio de clave (camino normal con
     * JS) posteaba a /livewire/update, el middleware lo bounceaba (302) ANTES de
     * correr guardar() y el cliente nunca podía cambiar la clave en el primer ingreso.
     */
    public function test_middleware_deja_pasar_livewire_pero_bloquea_lo_demas(): void
    {
        $this->actingAs($this->clientePrimerIngreso(), 'web');
        $mw = new AsegurarClaveCambiada();

        // /livewire/update → pasa (corre el siguiente middleware/handler).
        $paso = false;
        $mw->handle(Request::create('/livewire/update', 'POST'), function () use (&$paso) {
            $paso = true;

            return response('ok');
        });
        $this->assertTrue($paso, 'El middleware no debe bloquear /livewire/update');

        // Una ruta normal SÍ se redirige al cambio de clave.
        $resp = $mw->handle(Request::create('/productos', 'GET'), fn () => response('next'));
        $this->assertSame(302, $resp->getStatusCode());
        $this->assertStringContainsString('cambiar-clave', $resp->headers->get('Location'));
    }

    public function test_componente_cambia_la_clave_y_baja_el_flag(): void
    {
        $cliente = $this->clientePrimerIngreso();
        $this->actingAs($cliente, 'web');

        Livewire::test(CambiarClave::class)
            ->set('nueva', 'ClaveNueva2026')
            ->set('repetir', 'ClaveNueva2026')
            ->call('guardar')
            ->assertRedirect(route('home'));

        $cliente->refresh();
        $this->assertFalse((bool) $cliente->debe_cambiar_clave);
        $this->assertTrue(Hash::check('ClaveNueva2026', $cliente->password));
    }

    public function test_no_acepta_el_cuit_como_clave_nueva(): void
    {
        $cliente = $this->clientePrimerIngreso();
        $this->actingAs($cliente, 'web');

        Livewire::test(CambiarClave::class)
            ->set('nueva', '20.111.111-118')   // = el CUIT (con formato) → debe rechazar
            ->set('repetir', '20.111.111-118')
            ->call('guardar')
            ->assertHasErrors('nueva');

        $this->assertTrue((bool) $cliente->fresh()->debe_cambiar_clave);   // sigue pendiente
    }
}

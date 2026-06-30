<?php

namespace Tests\Feature;

use App\Http\Middleware\AsegurarClaveStaff;
use App\Livewire\Auth\CambiarClaveStaff;
use App\Livewire\Auth\StaffLogin;
use App\Livewire\GestionPersonal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CambiarClaveStaffTest extends TestCase
{
    use RefreshDatabase;

    private function dev(bool $forzado = true): User
    {
        return User::create([
            'name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev',
            'password' => Hash::make('tecnocel'), 'activo' => true, 'debe_cambiar_clave' => $forzado,
        ]);
    }

    public function test_middleware_deja_pasar_livewire_pero_bloquea_lo_demas(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $mw = new AsegurarClaveStaff();

        $paso = false;
        $mw->handle(Request::create('/livewire/update', 'POST'), function () use (&$paso) {
            $paso = true;

            return response('ok');
        });
        $this->assertTrue($paso);

        $resp = $mw->handle(Request::create('/gestion/productos', 'GET'), fn () => response('next'));
        $this->assertSame(302, $resp->getStatusCode());
        $this->assertStringContainsString('cambiar-clave', $resp->headers->get('Location'));
    }

    public function test_staff_forzado_es_redirigido_pero_ve_la_pantalla_de_cambio(): void
    {
        $this->actingAs($this->dev(), 'staff');

        $this->get(route('gestion.dashboard'))->assertRedirect(route('gestion.cambiar-clave'));
        $this->get(route('gestion.cambiar-clave'))->assertOk();
    }

    public function test_login_staff_redirige_al_cambio(): void
    {
        $this->dev();

        Livewire::test(StaffLogin::class)
            ->set('email', 'dev@tecnocel.com.ar')
            ->set('password', 'tecnocel')
            ->call('login')
            ->assertRedirect(route('gestion.cambiar-clave'));
    }

    public function test_componente_cambia_la_clave_y_baja_el_flag(): void
    {
        $dev = $this->dev();
        $this->actingAs($dev, 'staff');

        Livewire::test(CambiarClaveStaff::class)
            ->set('nueva', 'ClaveStaff2026')
            ->set('repetir', 'ClaveStaff2026')
            ->call('guardar')
            ->assertHasNoErrors();

        $dev->refresh();
        $this->assertFalse((bool) $dev->debe_cambiar_clave);
        $this->assertTrue(Hash::check('ClaveStaff2026', $dev->password));
    }

    public function test_no_acepta_la_misma_clave_actual(): void
    {
        $dev = $this->dev();
        $this->actingAs($dev, 'staff');

        Livewire::test(CambiarClaveStaff::class)
            ->set('nueva', 'tecnocel')   // = la inicial → debe rechazar (además es <8)
            ->set('repetir', 'tecnocel')
            ->call('guardar')
            ->assertHasErrors('nueva');

        $this->assertTrue((bool) $dev->fresh()->debe_cambiar_clave);
    }

    public function test_reset_de_clave_desde_el_panel_fuerza_el_cambio(): void
    {
        $dev = $this->dev(forzado: false);
        $this->actingAs($dev, 'staff');
        $otro = User::create(['name' => 'Vend', 'email' => 'v@tecnocel.com.ar', 'rol' => 'vendedor',
            'cod_vended' => '02', 'password' => Hash::make('x'), 'activo' => true, 'debe_cambiar_clave' => false]);

        Livewire::test(GestionPersonal::class)
            ->call('editar', $otro->id)
            ->set('ePassword', 'NuevaTemporal9')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertTrue((bool) $otro->fresh()->debe_cambiar_clave);   // reset → forzado
    }
}

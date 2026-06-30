<?php

namespace Tests\Feature;

use App\Livewire\Auth\CambiarClave;
use App\Livewire\Auth\Login;
use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class LoginMayoristaTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(array $extra = []): Cliente
    {
        return Cliente::create(array_merge([
            'cod_client'         => '01234',
            'razon_social'       => 'CLIENTE DE PRUEBA SRL',
            'cuit'               => '20304050607',
            'password'           => Hash::make('20304050607'),
            'debe_cambiar_clave' => true,
            'autorizado_web'     => true,
            'habilitado'         => true,
        ], $extra));
    }

    public function test_login_con_cuit_redirige_a_cambio_de_clave_obligatorio(): void
    {
        $this->cliente();

        Livewire::test(Login::class)
            ->set('codigo', '1234')          // tolera codigo sin ceros a la izquierda
            ->set('password', '20-30405060-7') // tolera CUIT con guiones
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('cambiar-clave'));

        $this->assertAuthenticated();
    }

    public function test_login_con_clave_alfanumerica_definitiva(): void
    {
        // Regresión: el login NO debe quitarle las letras a la contraseña (antes la
        // "limpiaba" a solo dígitos para tolerar el CUIT, y dejaba afuera a todo
        // cliente que ya cambió su clave por una alfanumérica).
        $this->cliente([
            'password'           => Hash::make('MiClaveSegura26'),
            'debe_cambiar_clave' => false,
        ]);

        Livewire::test(Login::class)
            ->set('codigo', '1234')
            ->set('password', 'MiClaveSegura26')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }

    public function test_password_incorrecta_falla(): void
    {
        $this->cliente();

        Livewire::test(Login::class)
            ->set('codigo', '1234')
            ->set('password', '99999999999')
            ->call('login')
            ->assertHasErrors('codigo');

        $this->assertGuest();
    }

    public function test_cliente_no_autorizado_no_entra(): void
    {
        $this->cliente(['autorizado_web' => false]);

        Livewire::test(Login::class)
            ->set('codigo', '1234')
            ->set('password', '20304050607')
            ->call('login')
            ->assertHasErrors('codigo');

        $this->assertGuest();
    }

    public function test_cliente_bloqueado_con_clave_correcta_recibe_mensaje_claro(): void
    {
        // Si las credenciales son válidas pero la empresa bloqueó el acceso web,
        // el mensaje debe decir "deshabilitada", no "contraseña incorrecta"
        // (no mandarlo a resetear una clave que está bien).
        $this->cliente([
            'password'           => Hash::make('MiClaveSegura26'),
            'debe_cambiar_clave' => false,
            'autorizado_web'     => false,
        ]);

        Livewire::test(Login::class)
            ->set('codigo', '1234')
            ->set('password', 'MiClaveSegura26')
            ->call('login')
            ->assertHasErrors('codigo')
            ->assertSee('deshabilitada');

        $this->assertGuest();
    }

    public function test_cambio_de_clave_actualiza_y_libera_el_sitio(): void
    {
        $cliente = $this->cliente();
        $this->actingAs($cliente);

        Livewire::test(CambiarClave::class)
            ->set('nueva', 'MiClaveNueva2026')
            ->set('repetir', 'MiClaveNueva2026')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertRedirect(route('home'));

        $cliente->refresh();
        $this->assertFalse($cliente->debe_cambiar_clave);
        $this->assertTrue(Hash::check('MiClaveNueva2026', $cliente->password));
    }

    public function test_no_permite_usar_el_cuit_como_clave_nueva(): void
    {
        $cliente = $this->cliente();
        $this->actingAs($cliente);

        Livewire::test(CambiarClave::class)
            ->set('nueva', '20304050607')
            ->set('repetir', '20304050607')
            ->call('guardar')
            ->assertHasErrors('nueva');

        $cliente->refresh();
        $this->assertTrue($cliente->debe_cambiar_clave);
    }

    public function test_middleware_fuerza_cambio_antes_de_navegar(): void
    {
        $cliente = $this->cliente();

        $this->actingAs($cliente)
            ->get(route('home'))
            ->assertRedirect(route('cambiar-clave'));
    }

    // --- Fallback HTML nativo (POST sin Livewire): red de seguridad si el JS no carga ---

    public function test_fallback_nativo_cambia_la_clave_sin_js(): void
    {
        $cliente = $this->cliente();

        $this->actingAs($cliente)
            ->post(route('cambiar-clave.store'), [
                'nueva'   => 'MiClaveNueva2026',
                'repetir' => 'MiClaveNueva2026',
            ])
            ->assertRedirect(route('home'));

        $cliente->refresh();
        $this->assertFalse($cliente->debe_cambiar_clave);
        $this->assertTrue(Hash::check('MiClaveNueva2026', $cliente->password));
    }

    public function test_fallback_nativo_rechaza_el_cuit_como_clave(): void
    {
        $cliente = $this->cliente();

        $this->actingAs($cliente)
            ->from(route('cambiar-clave'))
            ->post(route('cambiar-clave.store'), [
                'nueva'   => '20304050607',
                'repetir' => '20304050607',
            ])
            ->assertRedirect(route('cambiar-clave'))
            ->assertSessionHasErrors('nueva');

        $cliente->refresh();
        $this->assertTrue($cliente->debe_cambiar_clave);
    }

    public function test_fallback_nativo_rechaza_claves_que_no_coinciden(): void
    {
        $cliente = $this->cliente();

        $this->actingAs($cliente)
            ->from(route('cambiar-clave'))
            ->post(route('cambiar-clave.store'), [
                'nueva'   => 'MiClaveNueva2026',
                'repetir' => 'OtraDistinta2026',
            ])
            ->assertSessionHasErrors('repetir');

        $cliente->refresh();
        $this->assertTrue($cliente->debe_cambiar_clave);
    }
}

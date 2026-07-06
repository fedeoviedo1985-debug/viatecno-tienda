<?php

namespace Tests\Feature;

use App\Livewire\Auth\RecuperarClave;
use App\Livewire\Auth\RestablecerClave;
use App\Models\Cliente;
use App\Notifications\RecuperarClaveCliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

// Recupero de contraseña del cliente por email (broker 'clientes', token por cod_client).
class RecuperarClaveTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(array $extra = []): Cliente
    {
        return Cliente::create(array_merge([
            'cod_client' => '01234', 'razon_social' => 'CLI', 'cuit' => '20111',
            'email' => 'cliente@example.com',
            'password' => Hash::make('viejaclave'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true,
        ], $extra));
    }

    public function test_envia_link_si_tiene_email(): void
    {
        Notification::fake();
        $c = $this->cliente();

        Livewire::test(RecuperarClave::class)
            ->set('codigo', '1234')   // se normaliza a 01234
            ->call('enviar')
            ->assertHasNoErrors();

        Notification::assertSentTo($c, RecuperarClaveCliente::class);
    }

    public function test_retail_recupera_por_email(): void
    {
        Notification::fake();
        $c = $this->cliente(['cod_client' => 'W00001', 'es_retail' => true, 'email' => 'ana@example.com']);

        Livewire::test(RecuperarClave::class)
            ->set('codigo', 'Ana@Example.com')   // case-insensitive
            ->call('enviar')
            ->assertHasNoErrors();

        Notification::assertSentTo($c, RecuperarClaveCliente::class);
    }

    public function test_email_repetido_prioriza_la_cuenta_retail(): void
    {
        Notification::fake();
        $mayorista = $this->cliente(['cod_client' => '00500', 'email' => 'compartido@example.com']);
        $retail = $this->cliente(['cod_client' => 'W00002', 'es_retail' => true, 'email' => 'compartido@example.com']);

        Livewire::test(RecuperarClave::class)
            ->set('codigo', 'compartido@example.com')
            ->call('enviar')
            ->assertHasNoErrors();

        Notification::assertSentTo($retail, RecuperarClaveCliente::class);
        Notification::assertNotSentTo($mayorista, RecuperarClaveCliente::class);
    }

    public function test_email_desconocido_no_envia(): void
    {
        Notification::fake();

        Livewire::test(RecuperarClave::class)
            ->set('codigo', 'nadie@example.com')
            ->call('enviar')
            ->assertHasErrors('codigo');

        Notification::assertNothingSent();
    }

    public function test_sin_email_no_envia(): void
    {
        Notification::fake();
        $this->cliente(['email' => null]);

        Livewire::test(RecuperarClave::class)
            ->set('codigo', '1234')
            ->call('enviar')
            ->assertHasErrors('codigo');

        Notification::assertNothingSent();
    }

    public function test_cliente_inexistente_no_envia(): void
    {
        Livewire::test(RecuperarClave::class)
            ->set('codigo', '98765')
            ->call('enviar')
            ->assertHasErrors('codigo');
    }

    public function test_restablece_con_token_valido(): void
    {
        $c = $this->cliente();
        $token = Password::broker('clientes')->createToken($c);

        Livewire::test(RestablecerClave::class, ['token' => $token, 'cod' => $c->cod_client])
            ->set('password', 'nuevaclave123')
            ->set('password_confirmation', 'nuevaclave123')
            ->call('restablecer')
            ->assertSet('listo', true);

        $this->assertTrue(Hash::check('nuevaclave123', $c->fresh()->password));
    }

    public function test_no_restablece_con_token_invalido(): void
    {
        $c = $this->cliente();

        Livewire::test(RestablecerClave::class, ['token' => 'token-trucho', 'cod' => $c->cod_client])
            ->set('password', 'nuevaclave123')
            ->set('password_confirmation', 'nuevaclave123')
            ->call('restablecer')
            ->assertHasErrors('password');

        $this->assertTrue(Hash::check('viejaclave', $c->fresh()->password));
    }
}

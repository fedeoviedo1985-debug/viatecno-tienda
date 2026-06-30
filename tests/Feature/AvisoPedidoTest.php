<?php

namespace Tests\Feature;

use App\Livewire\AvisoPedidos;
use App\Mail\PedidoNuevoMail;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use App\Support\AvisoPedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AvisoPedidoTest extends TestCase
{
    use RefreshDatabase;

    private function pedido(string $codVend = '02'): Pedido
    {
        $cli = Cliente::create(['cod_client' => '00001', 'razon_social' => 'CLI', 'cuit' => '2011',
            'cod_vended' => $codVend, 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);

        return Pedido::create(['numero' => 'P-00001', 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'CLI', 'dolar' => 1000, 'total' => 5000, 'unidades' => 3, 'estado' => 'en_espera']);
    }

    public function test_no_manda_nada_si_no_hay_canales_configurados(): void
    {
        config(['services.avisos.emails' => [], 'services.avisos.telegram_token' => null, 'services.avisos.telegram_chat' => null]);
        Mail::fake();
        Http::fake();

        AvisoPedido::nuevo($this->pedido());

        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_manda_email_a_las_casillas_configuradas(): void
    {
        config(['services.avisos.emails' => ['equipo@tecnocel.com.ar']]);
        Mail::fake();

        AvisoPedido::nuevo($this->pedido());

        Mail::assertSent(PedidoNuevoMail::class, fn ($m) => $m->hasTo('equipo@tecnocel.com.ar'));
    }

    public function test_suma_el_email_del_vendedor_del_cliente(): void
    {
        config(['services.avisos.emails' => []]);
        User::create(['name' => 'Vend', 'email' => 'vend09@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('x')]);
        Mail::fake();

        AvisoPedido::nuevo($this->pedido('09'));

        Mail::assertSent(PedidoNuevoMail::class, fn ($m) => $m->hasTo('vend09@tecnocel.com.ar'));
    }

    public function test_manda_telegram_si_hay_bot(): void
    {
        config(['services.avisos.emails' => [], 'services.avisos.telegram_token' => 'TKN', 'services.avisos.telegram_chat' => '123']);
        Http::fake();

        AvisoPedido::nuevo($this->pedido());

        Http::assertSent(fn ($r) => str_contains($r->url(), 'api.telegram.org/botTKN/sendMessage'));
    }

    public function test_el_componente_vivo_avisa_cuando_entra_un_pedido(): void
    {
        $dev = User::create(['name' => 'Dev', 'email' => 'd@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $this->actingAs($dev, 'staff');

        $comp = Livewire::test(AvisoPedidos::class);   // arranca en 0
        $this->pedido();                                // entra uno nuevo (en_espera)

        $comp->call('chequear')
            ->assertDispatched('pedido-nuevo')
            ->assertSet('cuenta', 1);
    }
}

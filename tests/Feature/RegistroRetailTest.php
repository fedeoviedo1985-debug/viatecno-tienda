<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Registro;
use App\Models\Cliente;
use App\Models\Producto;
use App\Support\Carrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

// Registro RETAIL (consumidor final): email + clave, código serie W#####,
// autologin, y login unificado por email (los mayoristas siguen con su nº).
class RegistroRetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('registro:127.0.0.1');
    }

    private function registrar(string $email = 'ana@example.com')
    {
        return Livewire::test(Registro::class)
            ->set('nombre', 'Ana Pérez')
            ->set('email', $email)
            ->set('password', 'clave-segura-123')
            ->set('password_confirmation', 'clave-segura-123')
            ->call('registrar');
    }

    public function test_registro_crea_cliente_retail_y_lo_loguea(): void
    {
        $this->registrar()->assertHasNoErrors();

        $c = Cliente::where('email', 'ana@example.com')->first();
        $this->assertNotNull($c);
        $this->assertSame('W00001', $c->cod_client);
        $this->assertSame('ANA PÉREZ', $c->razon_social);
        $this->assertTrue($c->es_retail);
        $this->assertTrue($c->autorizado_web);
        $this->assertFalse($c->debe_cambiar_clave);
        $this->assertTrue(Hash::check('clave-segura-123', $c->password));

        $this->assertTrue(Auth::check());
        $this->assertSame($c->id, Auth::id());
    }

    public function test_codigos_retail_son_secuenciales_y_no_tocan_el_padron(): void
    {
        Cliente::create([
            'cod_client' => '10642', 'razon_social' => 'MAYORISTA', 'cuit' => '20111111112',
            'password' => 'x', 'autorizado_web' => true, 'habilitado' => true,
        ]);

        $this->registrar('uno@example.com');
        Auth::logout();
        $this->registrar('dos@example.com');

        $this->assertSame(
            ['W00001', 'W00002'],
            Cliente::where('es_retail', true)->orderBy('cod_client')->pluck('cod_client')->all()
        );
    }

    public function test_email_duplicado_es_rechazado(): void
    {
        $this->registrar();
        Auth::logout();

        $this->registrar()->assertHasErrors(['email']);
        $this->assertSame(1, Cliente::where('email', 'ana@example.com')->count());
    }

    public function test_con_carrito_armado_redirige_al_carrito(): void
    {
        Producto::create([
            'codigo' => 'SC1', 'descripcion' => 'CASE', 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'subcategoria' => '', 'grupo' => 'G', 'color' => null,
            'precio_usd' => 2, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
        Carrito::vaciar();
        Carrito::agregar('SC1');

        $this->registrar()->assertRedirect(route('carrito'));
        $this->assertSame(1, Carrito::cantidadTotal());   // el carrito sobrevive al registro
    }

    public function test_login_por_email_funciona(): void
    {
        $this->registrar();
        Auth::logout();

        Livewire::test(Login::class)
            ->set('codigo', 'ana@example.com')
            ->set('password', 'clave-segura-123')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertTrue(Auth::check());
        $this->assertSame('W00001', Auth::user()->cod_client);
    }

    public function test_login_mayorista_por_numero_sigue_funcionando(): void
    {
        Cliente::create([
            'cod_client' => '00001', 'razon_social' => 'MAYORISTA', 'cuit' => '20111111112',
            'password' => 'clave-w', 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true,
        ]);

        Livewire::test(Login::class)
            ->set('codigo', '1')          // se normaliza a 00001
            ->set('password', 'clave-w')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertTrue(Auth::check());
        $this->assertSame('00001', Auth::user()->cod_client);
    }
}

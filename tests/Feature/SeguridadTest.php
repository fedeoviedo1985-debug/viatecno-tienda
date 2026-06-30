<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\StaffLogin;
use App\Livewire\GestionGanancias;
use App\Livewire\GestionPersonal;
use App\Livewire\VistaCuentaCorriente;
use App\Models\CcMovimiento;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod, string $pass = 'x'): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => "CLI {$cod}", 'cuit' => '20' . $cod . '01',
            'cod_vended' => '02', 'password' => Hash::make($pass), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
    }

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0;
        $n++;

        return User::create(['name' => 'S', 'email' => "s{$n}@t.com", 'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);
    }

    // ── IDOR: $cod de la cuenta corriente está #[Locked] ───────────────────────
    public function test_cliente_no_puede_espiar_la_cuenta_de_otro_cambiando_cod(): void
    {
        $a = $this->cliente('00001');
        $this->cliente('00002');
        CcMovimiento::create(['empresa' => 'marcas', 'moneda' => 'ARS', 'cod_client' => '00002', 'cod_vended' => '02',
            'fecha_emis' => '2026-01-01', 't_comp' => 'FAC', 'n_comp' => 'SECRETO-B', 'estado' => 'PEN', 'importe' => 999999, 'signo' => 1]);

        Livewire::actingAs($a);
        $comp = Livewire::test(VistaCuentaCorriente::class)->assertSet('cod', '00001');

        try {
            $comp->set('cod', '00002');   // propiedad locked → no debe aplicar
        } catch (\Throwable $e) {
            // ok: Livewire rechaza el cambio de una propiedad locked
        }

        $this->assertSame('00001', $comp->get('cod'));      // sigue en el suyo
        $comp->assertDontSee('SECRETO-B');                  // no filtró el comprobante de B
    }

    // ── IDOR: $clienteSel del panel del vendedor está #[Locked] ────────────────
    public function test_vendedor_no_puede_abrir_un_cliente_ajeno_cambiando_clienteSel(): void
    {
        $vend = $this->staff('vendedor', '09');
        Livewire::actingAs($vend, 'staff');
        $comp = Livewire::test(\App\Livewire\VendedorPanel::class);

        try {
            $comp->set('clienteSel', '00002');   // locked → no aplica
        } catch (\Throwable $e) {
        }

        $this->assertNull($comp->get('clienteSel'));
    }

    // ── Fuerza bruta: login de cliente con rate-limit ──────────────────────────
    public function test_login_cliente_se_bloquea_por_fuerza_bruta(): void
    {
        RateLimiter::clear('login:00001|127.0.0.1');
        $this->cliente('00001', 'claveCorrecta');

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)->set('codigo', '00001')->set('password', 'mal')->call('login');
        }

        // El 6º intento, INCLUSO con la clave correcta, está bloqueado por el límite.
        Livewire::test(Login::class)->set('codigo', '00001')->set('password', 'claveCorrecta')->call('login')
            ->assertHasErrors('codigo');
        $this->assertGuest('web');
    }

    public function test_login_staff_se_bloquea_por_fuerza_bruta(): void
    {
        RateLimiter::clear('staff-login:admin@t.com|127.0.0.1');
        User::create(['name' => 'Dev', 'email' => 'admin@t.com', 'rol' => 'dev', 'activo' => true, 'password' => Hash::make('claveCorrecta')]);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(StaffLogin::class)->set('email', 'admin@t.com')->set('password', 'mal')->call('login');
        }

        Livewire::test(StaffLogin::class)->set('email', 'admin@t.com')->set('password', 'claveCorrecta')->call('login')
            ->assertHasErrors('email');
        $this->assertGuest('staff');
    }

    // ── Escalada de privilegios: componentes admin bloquean por rol en mount ───
    public function test_un_vendedor_no_puede_montar_gestion_personal(): void
    {
        Livewire::actingAs($this->staff('vendedor', '09'), 'staff');
        Livewire::test(GestionPersonal::class)->assertForbidden();
    }

    public function test_un_dev_no_puede_montar_las_ganancias_privadas_del_ceo(): void
    {
        Livewire::actingAs($this->staff('dev'), 'staff');
        Livewire::test(GestionGanancias::class)->assertForbidden();
    }
}

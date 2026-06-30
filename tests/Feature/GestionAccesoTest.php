<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// El índice /gestion manda al lugar correcto según sesión y rol (antes daba 404).
class GestionAccesoTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0;
        $n++;

        return User::create(['name' => 'X', 'email' => "g{$n}@t.com", 'rol' => $rol,
            'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);
    }

    public function test_invitado_va_al_login(): void
    {
        $this->get('/gestion')->assertRedirect(route('gestion.login'));
    }

    public function test_dev_va_al_dashboard(): void
    {
        $this->actingAs($this->staff('dev'), 'staff')
            ->get('/gestion')->assertRedirect(route('gestion.dashboard'));
    }

    public function test_ceo_va_al_dashboard(): void
    {
        $this->actingAs($this->staff('ceo'), 'staff')
            ->get('/gestion')->assertRedirect(route('gestion.dashboard'));
    }

    public function test_vendedor_va_a_mis_ventas(): void
    {
        $this->actingAs($this->staff('vendedor', '02'), 'staff')
            ->get('/gestion')->assertRedirect(route('gestion.mis-ventas'));
    }
}

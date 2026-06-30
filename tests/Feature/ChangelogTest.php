<?php

namespace Tests\Feature;

use App\Livewire\GestionChangelog;
use App\Models\Changelog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ChangelogTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "s{$n}@t.com", 'rol' => $rol, 'activo' => true, 'password' => Hash::make('x')]);
    }

    public function test_ruta_dev_y_ceo(): void
    {
        $this->actingAs($this->staff('vendedor'), 'staff')->get(route('gestion.changelog'))->assertForbidden();
        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.changelog'))->assertOk();
        $this->actingAs($this->staff('dev'), 'staff')->get(route('gestion.changelog'))->assertOk();
    }

    public function test_el_changelog_es_solo_lectura(): void
    {
        // Integridad: NO se puede crear/editar/borrar desde la web (ni el Dev). El
        // componente solo lista; los métodos de escritura ya no existen.
        $this->assertFalse(method_exists(GestionChangelog::class, 'nuevo'));
        $this->assertFalse(method_exists(GestionChangelog::class, 'guardar'));
        $this->assertFalse(method_exists(GestionChangelog::class, 'editar'));
        $this->assertFalse(method_exists(GestionChangelog::class, 'eliminar'));
    }

    public function test_muestra_las_entradas_seedeadas(): void
    {
        Changelog::create(['fecha' => '2026-06-18 09:48', 'tipo' => 'nuevo', 'titulo' => 'Hito de prueba', 'descripcion' => 'x']);

        Livewire::actingAs($this->staff('dev'), 'staff');
        Livewire::test(GestionChangelog::class)->assertSee('Hito de prueba');
    }
}

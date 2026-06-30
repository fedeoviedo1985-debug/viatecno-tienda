<?php

namespace Tests\Feature;

use App\Livewire\GestionPersonal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GestionPersonalTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0;
        $n++;
        return User::create([
            'name' => ucfirst($rol)." {$n}", 'email' => "{$rol}{$n}@tecnocel.com.ar",
            'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    public function test_la_ruta_personal_es_solo_dev(): void
    {
        $this->get(route('gestion.personal'))->assertRedirect(route('gestion.login'));

        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.personal'))->assertForbidden();
        $this->actingAs($this->staff('vendedor', '02'), 'staff')->get(route('gestion.personal'))->assertForbidden();
        $this->actingAs($this->staff('dev'), 'staff')->get(route('gestion.personal'))->assertOk();
    }

    public function test_dev_crea_un_vendedor_con_codigo(): void
    {
        $this->actingAs($this->staff('dev'), 'staff');

        Livewire::test(GestionPersonal::class)
            ->call('nuevo')
            ->set('eName', 'Demian')
            ->set('eEmail', 'demian@tecnocel.com.ar')
            ->set('eRol', 'vendedor')
            ->set('eCodVended', '13')
            ->set('ePassword', 'secreta1')
            ->call('guardar')
            ->assertHasNoErrors();

        $u = User::where('email', 'demian@tecnocel.com.ar')->first();
        $this->assertNotNull($u);
        $this->assertSame('vendedor', $u->rol);
        $this->assertSame('13', $u->cod_vended);
        $this->assertTrue(Hash::check('secreta1', $u->password));
    }

    public function test_vendedor_requiere_codigo(): void
    {
        $this->actingAs($this->staff('dev'), 'staff');

        Livewire::test(GestionPersonal::class)
            ->call('nuevo')
            ->set('eName', 'Sin código')
            ->set('eEmail', 'sincodigo@tecnocel.com.ar')
            ->set('eRol', 'vendedor')
            ->set('eCodVended', '')
            ->set('ePassword', 'secreta1')
            ->call('guardar')
            ->assertHasErrors('eCodVended');
    }

    public function test_email_no_se_repite(): void
    {
        $this->actingAs($this->staff('dev'), 'staff');
        $existente = $this->staff('vendedor', '02');

        Livewire::test(GestionPersonal::class)
            ->call('nuevo')
            ->set('eName', 'Otro')
            ->set('eEmail', $existente->email)
            ->set('eRol', 'ceo')
            ->set('ePassword', 'secreta1')
            ->call('guardar')
            ->assertHasErrors('eEmail');
    }

    public function test_el_ceo_role_al_editar_limpia_cod_vended(): void
    {
        $this->actingAs($this->staff('dev'), 'staff');
        $v = $this->staff('vendedor', '02');

        Livewire::test(GestionPersonal::class)
            ->call('editar', $v->id)
            ->set('eRol', 'ceo')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertNull($v->fresh()->cod_vended);
    }

    public function test_dev_no_puede_autoquitarse_el_rol(): void
    {
        $dev = $this->staff('dev');
        $this->actingAs($dev, 'staff');

        Livewire::test(GestionPersonal::class)
            ->call('editar', $dev->id)
            ->set('eRol', 'ceo')
            ->call('guardar')
            ->assertHasErrors('eRol');

        $this->assertSame('dev', $dev->fresh()->rol);
    }

    public function test_dev_no_puede_autodesactivarse(): void
    {
        $dev = $this->staff('dev');
        $this->actingAs($dev, 'staff');

        Livewire::test(GestionPersonal::class)->call('toggleActivo', $dev->id);

        $this->assertTrue($dev->fresh()->activo);
    }

    public function test_toggle_activo_a_otro(): void
    {
        $this->actingAs($this->staff('dev'), 'staff');
        $v = $this->staff('vendedor', '02');

        Livewire::test(GestionPersonal::class)->call('toggleActivo', $v->id);
        $this->assertFalse($v->fresh()->activo);
    }
}

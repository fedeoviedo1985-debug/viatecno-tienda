<?php

namespace Tests\Feature;

use App\Livewire\GestionBanners;
use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GestionBannersTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    public function test_requiere_staff(): void
    {
        $this->get(route('gestion.banners'))->assertRedirect(route('gestion.login'));
    }

    public function test_crear_editar_y_subir_imagen(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');

        $c = Livewire::test(GestionBanners::class);
        $c->call('crear');
        $banner = Banner::first();
        $this->assertNotNull($banner);

        $c->set('eTitulo', 'Liquidación')
            ->set('eSubtitulo', 'Hasta agotar stock')
            ->set('eLink', '/productos')
            ->set('foto', UploadedFile::fake()->image('promo.jpg', 1200, 600))
            ->call('guardar')
            ->assertDispatched('guardado');

        $banner->refresh();
        $this->assertSame('Liquidación', $banner->titulo);
        $this->assertSame('/productos', $banner->link);
        $this->assertStringEndsWith('.webp', $banner->imagen);
        Storage::disk('public')->assertExists($banner->imagen);
    }

    public function test_toggle_y_orden(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $a = Banner::create(['titulo' => 'A', 'orden' => 1, 'activo' => true]);
        $b = Banner::create(['titulo' => 'B', 'orden' => 2, 'activo' => true]);

        $c = Livewire::test(GestionBanners::class);
        $c->call('toggleActivo', $a->id);
        $this->assertFalse($a->fresh()->activo);

        // Bajar A lo pone después de B.
        $c->call('mover', $a->id, 1);
        $this->assertGreaterThan($b->fresh()->orden, $a->fresh()->orden);
    }

    public function test_eliminar_borra_banner_y_archivo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        Storage::disk('public')->put('banners/x.webp', 'x');
        $b = Banner::create(['titulo' => 'X', 'imagen' => 'banners/x.webp', 'activo' => true]);

        Livewire::test(GestionBanners::class)->call('eliminar', $b->id);

        $this->assertNull(Banner::find($b->id));
        Storage::disk('public')->assertMissing('banners/x.webp');
    }

    public function test_hero_muestra_banners_activos_o_placeholder(): void
    {
        // Sin banners: la home usa el diseño por defecto (slide de Vidrios Templados).
        $this->get('/')->assertOk()->assertSee('Vidrios Templados');

        // Con un banner activo con imagen: aparece su título y NO el placeholder.
        Banner::create(['titulo' => 'Mega Promo', 'imagen' => 'banners/p.webp', 'activo' => true, 'orden' => 1]);
        $this->get('/')->assertSee('Mega Promo')->assertDontSee('Vidrios Templados');

        // Un banner SIN imagen no se muestra (vuelve al placeholder).
        Banner::query()->update(['imagen' => null]);
        $this->get('/')->assertDontSee('Mega Promo')->assertSee('Vidrios Templados');
    }
}

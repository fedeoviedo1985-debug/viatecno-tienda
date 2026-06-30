<?php

namespace Tests\Feature;

use App\Livewire\GestionFotosColor;
use App\Models\FotoColor;
use App\Models\Producto;
use App\Models\User;
use App\Support\Categoria;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GestionFotosColorTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function vendedor(): User
    {
        return User::create(['name' => 'Vend', 'email' => 'v@tecnocel.com.ar', 'rol' => 'vendedor', 'cod_vended' => '09', 'password' => Hash::make('x')]);
    }

    private function prod(string $codigo, string $desc): Producto
    {
        $sep = Variante::separar($desc);
        $cat = Categoria::de('SILICON CASE');

        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => 'SILICON CASE',
            'categoria' => $cat, 'subcategoria' => Categoria::subDe($cat, 'SILICON CASE'),
            'grupo' => 'SILICON CASE||' . mb_strtoupper($sep['base']), 'color' => $sep['color'],
            'precio_usd' => 2, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_guard_por_permiso(): void
    {
        $this->get(route('gestion.fotos-color'))->assertRedirect(route('gestion.login'));

        $this->actingAs($this->vendedor(), 'staff');
        $this->get(route('gestion.fotos-color'))->assertForbidden();
    }

    public function test_dev_entra(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $this->get(route('gestion.fotos-color'))->assertOk();
    }

    public function test_subir_foto_nivel_rubro(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $p = $this->prod('SC1', 'SILICON CASE A06 NEGRO');

        Livewire::test(GestionFotosColor::class)
            ->set('rubro', 'SILICON CASE')
            ->call('abrirRubro', $p->codigo)
            ->assertSet('mColor', 'Negro')
            ->assertSet('mGrupo', '')
            ->set('foto', UploadedFile::fake()->image('f.jpg', 800, 800))
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('fotos_color', ['rubro' => 'SILICON CASE', 'grupo' => '', 'color' => 'Negro']);
        $ruta = FotoColor::where('color', 'Negro')->first()->foto;
        Storage::disk('public')->assertExists($ruta);
    }

    public function test_subir_foto_nivel_grupo_gana_al_rubro(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $p = $this->prod('SC1', 'SILICON CASE A06 NEGRO');

        Livewire::test(GestionFotosColor::class)
            ->set('rubro', 'SILICON CASE')
            ->call('abrirGrupo', $p->codigo)
            ->assertSet('mGrupo', $p->grupo)
            ->set('foto', UploadedFile::fake()->image('f.jpg', 800, 800))
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('fotos_color', ['rubro' => 'SILICON CASE', 'grupo' => $p->grupo, 'color' => 'Negro']);
    }

    /** Pone una foto base real (cuadrado de color) en la biblioteca de un color. */
    private function fijarBase(string $color): void
    {
        $img = imagecreatetruecolor(30, 30);
        imagefilledrectangle($img, 0, 0, 29, 29, imagecolorallocate($img, 30, 80, 210));
        ob_start();
        imagewebp($img);
        $bytes = ob_get_clean();
        imagedestroy($img);
        Storage::disk('public')->put('fotos-color/base.webp', $bytes);
        FotoColor::fijar('SILICON CASE', '', $color, 'fotos-color/base.webp');
    }

    public function test_generar_variantes_propone_solo_colores_sin_foto_y_recoloreables(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $azul = $this->prod('SC-AZ', 'SILICON CASE A06 AZUL');
        $this->prod('SC-RO', 'SILICON CASE A06 ROJO');     // sin foto, recoloreable
        $this->prod('SC-NE', 'SILICON CASE A06 NEGRO');    // sin foto, NEUTRO → afuera
        $this->fijarBase('Azul');

        $comp = Livewire::test(GestionFotosColor::class)
            ->set('rubro', 'SILICON CASE')
            ->call('generarVariantes', $azul->codigo);

        $colores = collect($comp->get('previews'))->pluck('color')->all();
        $this->assertContains('Rojo', $colores);
        $this->assertNotContains('Negro', $colores);   // neutro no se genera
        $this->assertNotContains('Azul', $colores);    // es la base
    }

    public function test_confirmar_variantes_publica_como_generada(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $azul = $this->prod('SC-AZ', 'SILICON CASE A06 AZUL');
        $this->prod('SC-RO', 'SILICON CASE A06 ROJO');
        $this->fijarBase('Azul');

        Livewire::test(GestionFotosColor::class)
            ->set('rubro', 'SILICON CASE')
            ->call('generarVariantes', $azul->codigo)
            ->call('confirmarVariantes')
            ->assertDispatched('guardado');

        $reg = FotoColor::where('color', 'Rojo')->first();
        $this->assertNotNull($reg);
        $this->assertTrue($reg->generada);
        Storage::disk('public')->assertExists($reg->foto);
    }

    public function test_editor_previsualiza_y_guarda(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $azul = $this->prod('SC-AZ', 'SILICON CASE A06 AZUL');
        $this->fijarBase('Azul');

        $comp = Livewire::test(GestionFotosColor::class)
            ->set('rubro', 'SILICON CASE')
            ->call('abrirEditor', $azul->codigo)
            ->assertSet('edColor', 'Azul')
            ->set('edRealzar', true)
            ->call('previsualizarEdicion');

        $this->assertNotSame('', $comp->get('edPreview'));   // hay preview

        $comp->call('guardarEdicion')->assertDispatched('guardado');

        $reg = FotoColor::where('color', 'Azul')->first();
        $this->assertNotNull($reg);
        Storage::disk('public')->assertExists($reg->foto);
    }

    public function test_quitar_foto(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $p = $this->prod('SC1', 'SILICON CASE A06 NEGRO');
        Storage::disk('public')->put('fotos-color/x.webp', 'x');
        FotoColor::fijar('SILICON CASE', '', 'Negro', 'fotos-color/x.webp');

        Livewire::test(GestionFotosColor::class)
            ->set('rubro', 'SILICON CASE')
            ->call('quitarRubro', $p->codigo);

        $this->assertDatabaseMissing('fotos_color', ['rubro' => 'SILICON CASE', 'color' => 'Negro']);
        Storage::disk('public')->assertMissing('fotos-color/x.webp');
    }
}

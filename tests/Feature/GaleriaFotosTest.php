<?php

namespace Tests\Feature;

use App\Livewire\GestionProductos;
use App\Models\GrupoFoto;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Galería de fotos por modelo (extra, compartidas por todos los colores del grupo).
class GaleriaFotosTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $grupo, ?string $foto = null): Producto
    {
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => 'ART ' . $codigo, 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'subcategoria' => '', 'grupo' => $grupo, 'color' => null, 'marca' => '',
            'foto' => $foto, 'precio_usd' => 5, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    public function test_galeria_combina_portada_y_extras(): void
    {
        $p = $this->producto('A1', 'G1', 'productos/a1.webp');
        GrupoFoto::create(['grupo' => 'G1', 'ruta' => 'grupo-fotos/g1-1.webp', 'orden' => 1]);
        GrupoFoto::create(['grupo' => 'G1', 'ruta' => 'grupo-fotos/g1-2.webp', 'orden' => 2]);

        $g = $p->galeria();
        $this->assertCount(3, $g);                                       // portada + 2 extra
        $this->assertStringContainsString('productos/a1.webp', $g[0]);   // portada primero
        $this->assertStringContainsString('grupo-fotos/g1-1.webp', $g[1]);
    }

    public function test_fotos_extra_se_comparten_entre_colores_del_grupo(): void
    {
        $negro = $this->producto('A1NEG', 'G1', 'productos/neg.webp');
        $azul  = $this->producto('A1AZU', 'G1', 'productos/azu.webp');
        GrupoFoto::create(['grupo' => 'G1', 'ruta' => 'grupo-fotos/g1-1.webp', 'orden' => 1]);

        $this->assertCount(1, $negro->fotosExtra());
        $this->assertCount(1, $azul->fotosExtra());   // mismo grupo → la ven los dos colores
    }

    public function test_admin_agrega_y_quita_foto_del_modelo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $p = $this->producto('A1', 'G1');

        Livewire::test(GestionProductos::class)
            ->call('abrirFotos', $p->id)
            ->set('nuevaFotoModelo', UploadedFile::fake()->image('extra.jpg', 800, 800))
            ->call('agregarFotoModelo');

        $this->assertSame(1, GrupoFoto::where('grupo', 'G1')->count());
        $gf = GrupoFoto::where('grupo', 'G1')->first();
        Storage::disk('public')->assertExists($gf->ruta);

        Livewire::test(GestionProductos::class)->call('quitarFotoModelo', $gf->id);
        $this->assertSame(0, GrupoFoto::where('grupo', 'G1')->count());
        Storage::disk('public')->assertMissing($gf->ruta);
    }
}

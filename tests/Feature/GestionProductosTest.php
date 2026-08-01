<?php

namespace Tests\Feature;

use App\Livewire\GestionProductos;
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

class GestionProductosTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function producto(string $codigo = 'SC1', float $usd = 2.0): Producto
    {
        $desc = 'SILICON CASE A06 NEGRO';
        $sep = Variante::separar($desc);
        $cat = Categoria::de('SILICON CASE');
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => 'SILICON CASE',
            'categoria' => $cat, 'subcategoria' => Categoria::subDe($cat, 'SILICON CASE'),
            'grupo' => 'SILICON CASE||SILICON CASE A06', 'color' => $sep['color'],
            'precio_usd' => $usd, 'stock' => 5, 'disponibilidad' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_requiere_staff(): void
    {
        $this->get(route('gestion.productos'))->assertRedirect(route('gestion.login'));
    }

    public function test_toggle_publicado_y_destacado(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->producto();

        Livewire::test(GestionProductos::class)
            ->call('toggleActivo', $p->id)
            ->call('toggleDestacado', $p->id);

        $p->refresh();
        $this->assertFalse($p->activo);
        $this->assertTrue($p->destacado);
    }

    public function test_editar_nombre_y_precio(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->producto(usd: 2.0);

        Livewire::test(GestionProductos::class)
            ->call('editar', $p->id)
            ->set('eNombre', 'Funda Premium A06')
            ->set('ePrecioPesos', 12500)   // Via Tecno: precio final en pesos
            ->call('guardar')
            ->assertHasNoErrors();

        $p->refresh();
        $this->assertSame('Funda Premium A06', $p->nombre_comercial);
        $this->assertSame('Funda Premium A06', $p->nombreComercial());
        $this->assertSame(12500, (int) round($p->precioPesos()));
        $this->assertFalse($p->precio_fijado);   // sin tildar "Precio fijo" NO queda fijo: manda el sync
    }

    public function test_precio_fijo_es_una_decision_deliberada(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->producto(usd: 2.0);

        // Tildar "Precio fijo": queda fijo (el sync no lo pisa).
        Livewire::test(GestionProductos::class)
            ->call('editar', $p->id)
            ->set('ePrecioPesos', 9999)
            ->set('ePrecioFijo', true)
            ->call('guardar')
            ->assertHasNoErrors();
        $this->assertTrue($p->fresh()->precio_fijado);

        // Destildar: se des-fija y vuelve a mandar el sync de Tango.
        Livewire::test(GestionProductos::class)
            ->call('editar', $p->id)
            ->set('ePrecioFijo', false)
            ->call('guardar')
            ->assertHasNoErrors();
        $this->assertFalse($p->fresh()->precio_fijado);
    }

    public function test_subir_foto_genera_webp(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $p = $this->producto();

        Livewire::test(GestionProductos::class)
            ->call('editar', $p->id)
            ->set('foto', UploadedFile::fake()->image('foto.jpg', 1200, 1200))
            ->call('guardar')
            ->assertHasNoErrors();

        $p->refresh();
        $this->assertNotNull($p->foto);
        $this->assertStringEndsWith('.webp', $p->foto);
        Storage::disk('public')->assertExists($p->foto);
    }

    public function test_quitar_foto(): void
    {
        Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');
        $p = $this->producto();
        Storage::disk('public')->put('productos/sc1.webp', 'x');
        $p->update(['foto' => 'productos/sc1.webp']);

        Livewire::test(GestionProductos::class)->call('quitarFoto', $p->id);

        $this->assertNull($p->fresh()->foto);
        Storage::disk('public')->assertMissing('productos/sc1.webp');
    }

    public function test_cambiar_disponibilidad_la_fija(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = $this->producto();
        $p->update(['disponibilidad' => 'sin_stock', 'disp_fijada' => false]);

        Livewire::test(GestionProductos::class)
            ->call('cambiarDisponibilidad', $p->id, 'disponible');

        $p->refresh();
        $this->assertSame('disponible', $p->disponibilidad);
        $this->assertTrue($p->disp_fijada);   // queda marcado como fijado a mano

        // Valor inválido: no hace nada.
        Livewire::test(GestionProductos::class)->call('cambiarDisponibilidad', $p->id, 'cualquiera');
        $this->assertSame('disponible', $p->fresh()->disponibilidad);
    }

    public function test_reseed_tango_manda_sobre_disponibilidad(): void
    {
        // Regla Lucas 2026-06-19: TANGO manda sobre el stock/disponibilidad (para no
        // sobrevender). Un override manual de disponibilidad ya NO bloquea el sync.
        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents(database_path('seeders/data/productos.json')));
        $items = json_decode($crudo, true);
        $sinStock = collect($items)
            ->filter(fn ($i) => Producto::disponibilidadDesdeFlag($i['flag'] ?? '') === 'sin_stock')
            ->values();
        $this->assertGreaterThanOrEqual(2, $sinStock->count());

        $crear = fn (string $cod, bool $fijada) => Producto::create([
            'codigo' => $cod, 'descripcion' => 'X', 'rubro' => 'VIDRIOS 9D',
            'categoria' => 'vidrios', 'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '',
            'precio_usd' => 1, 'stock' => 0, 'disponibilidad' => 'disponible', 'disp_fijada' => $fijada, 'activo' => true,
        ]);

        $crear($sinStock[0]['codigo'], true);    // antes "fijado" a mano como disponible
        $crear($sinStock[1]['codigo'], false);

        $this->seed(\Database\Seeders\ProductoSeeder::class);

        // Ambos vuelven a sin_stock según Tango, haya habido override manual o no.
        $this->assertSame('sin_stock', Producto::where('codigo', $sinStock[0]['codigo'])->first()->disponibilidad);
        $this->assertSame('sin_stock', Producto::where('codigo', $sinStock[1]['codigo'])->first()->disponibilidad);
    }
}

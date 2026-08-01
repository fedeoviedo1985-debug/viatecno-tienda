<?php

namespace Tests\Feature;

use App\Livewire\GestionPersonal;
use App\Livewire\ImportarProductos;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Acceso por permiso a Productos + importador masivo + plantilla (pedido de Federico).
class ProductosImportTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function ceo(bool $puedeProductos = false): User
    {
        return User::create(['name' => 'Ceo', 'email' => 'ceo@t.com', 'rol' => 'ceo',
            'puede_productos' => $puedeProductos, 'password' => Hash::make('x')]);
    }

    private function vendedor(): User
    {
        return User::create(['name' => 'V', 'email' => 'v@t.com', 'rol' => 'vendedor', 'cod_vended' => '02', 'password' => Hash::make('x')]);
    }

    // ---- Acceso ----

    public function test_dev_accede_a_productos(): void
    {
        $this->actingAs($this->dev(), 'staff')->get(route('gestion.productos'))->assertOk();
    }

    public function test_ceo_con_permiso_accede(): void
    {
        $this->actingAs($this->ceo(true), 'staff')->get(route('gestion.productos'))->assertOk();
    }

    public function test_ceo_sin_permiso_no_accede(): void
    {
        $this->actingAs($this->ceo(false), 'staff')->get(route('gestion.productos'))->assertForbidden();
    }

    public function test_vendedor_no_accede(): void
    {
        $this->actingAs($this->vendedor(), 'staff')->get(route('gestion.productos'))->assertForbidden();
    }

    public function test_plantilla_descarga_para_autorizado_y_no_para_otros(): void
    {
        $this->actingAs($this->ceo(true), 'staff')->get(route('gestion.productos.plantilla'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->vendedor(), 'staff')->get(route('gestion.productos.plantilla'))->assertForbidden();
    }

    // ---- Permiso editable desde Personal ----

    public function test_dev_concede_y_revoca_permiso(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $ceo = $this->ceo(false);

        Livewire::test(GestionPersonal::class)->call('togglePuedeProductos', $ceo->id);
        $this->assertTrue($ceo->fresh()->puede_productos);

        Livewire::test(GestionPersonal::class)->call('togglePuedeProductos', $ceo->id);
        $this->assertFalse($ceo->fresh()->puede_productos);
    }

    // ---- Importador ----

    public function test_importa_crea_y_actualiza_por_codigo(): void
    {
        $this->actingAs($this->ceo(true), 'staff');

        // Producto existente que se debe actualizar.
        Producto::create(['codigo' => 'V9D188', 'descripcion' => 'VIEJO', 'rubro' => 'VIDRIOS',
            'precio_usd' => 0.1, 'activo' => false, 'disponibilidad' => 'sin_stock']);

        $csv = "Codigo,Descripcion,Rubro,Precio USD,Disponibilidad\n"
            . "CAES003,CASE ESPEJO SM A06,SILICON CASE,1.36,disponible\n"
            . "V9D188,VIDRIO 9D XM NOTE 13,VIDRIOS,0.55,disponible\n";
        $archivo = UploadedFile::fake()->createWithContent('productos.csv', $csv);

        Livewire::test(ImportarProductos::class)
            ->set('archivo', $archivo)
            ->call('importar')
            ->assertSet('resultado.creados', 1)
            ->assertSet('resultado.actualizados', 1);

        // Creado con atributos derivados.
        $nuevo = Producto::where('codigo', 'CAES003')->first();
        $this->assertNotNull($nuevo);
        $this->assertTrue($nuevo->activo);
        $this->assertSame('1.3600', (string) $nuevo->precio_usd);
        $this->assertNotSame('', (string) $nuevo->categoria);   // Atributos::derivar pobló la categoría

        // Actualizado (no duplicado).
        $this->assertSame(1, Producto::where('codigo', 'V9D188')->count());
        $this->assertSame('VIDRIO 9D XM NOTE 13', Producto::where('codigo', 'V9D188')->first()->descripcion);
    }

    public function test_importa_saltea_filas_sin_rubro(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $csv = "Codigo,Descripcion,Rubro,Precio USD,Disponibilidad\n"
            . "X1,SIN RUBRO,,1.00,disponible\n";
        $archivo = UploadedFile::fake()->createWithContent('p.csv', $csv);

        Livewire::test(ImportarProductos::class)
            ->set('archivo', $archivo)
            ->call('importar')
            ->assertSet('resultado.creados', 0);

        $this->assertSame(0, Producto::where('codigo', 'X1')->count());
    }

    public function test_importa_precio_sin_fijar_y_avisa_duplicados(): void
    {
        $this->actingAs($this->ceo(true), 'staff');
        $csv = "Codigo,Descripcion,Rubro,Precio USD,Disponibilidad\n"
            . "DUP1,CASE A,SILICON CASE,2.00,disponible\n"
            . "DUP1,CASE A REPETIDO,SILICON CASE,3.00,disponible\n";
        $archivo = UploadedFile::fake()->createWithContent('p.csv', $csv);

        $comp = Livewire::test(ImportarProductos::class)->set('archivo', $archivo)->call('importar');

        // El código repetido en el archivo NO duplica ni deja que la última fila pise: gana la 1ª.
        $this->assertSame(1, Producto::where('codigo', 'DUP1')->count());
        $prod = Producto::where('codigo', 'DUP1')->first();
        $this->assertSame('CASE A', $prod->descripcion);
        // El precio se importa pero NO queda fijo: por defecto manda el sync de Tango.
        $this->assertSame(2.0, (float) $prod->precio_usd);
        $this->assertFalse((bool) $prod->precio_fijado);
        // Avisa del duplicado.
        $errores = (array) $comp->get('resultado.errores');
        $this->assertNotEmpty(array_filter($errores, fn ($e) => str_contains($e, 'duplicado')));
    }

    public function test_vendedor_con_permiso_productos_no_ve_precios(): void
    {
        $v = $this->vendedor();
        $v->update(['puede_productos' => true]);

        // Gestiona el catálogo (Productos) pero NO ve/edita Precios.
        $this->actingAs($v, 'staff')->get(route('gestion.productos'))->assertOk();
        $this->actingAs($v, 'staff')->get(route('gestion.precios'))->assertForbidden();
    }

    public function test_ceo_con_permiso_si_ve_precios(): void
    {
        // Una cuenta NO-vendedor con permiso (ej. Federico) sí gestiona precios.
        $this->actingAs($this->ceo(true), 'staff')->get(route('gestion.precios'))->assertOk();
    }

    public function test_busqueda_solo_simbolos_no_devuelve_todo(): void
    {
        Producto::create(['codigo' => 'AAA', 'descripcion' => 'CASE', 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'subcategoria' => '', 'grupo' => 'G', 'precio_usd' => 1, 'stock' => 1,
            'disponibilidad' => 'disponible', 'activo' => true]);

        $q = Producto::query();
        \App\Support\Buscador::aplicar($q, '!! ?? ..');
        $this->assertSame(0, $q->count());
    }
}

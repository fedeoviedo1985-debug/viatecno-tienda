<?php

namespace Tests\Feature;

use App\Livewire\GestionFichas;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\SpecsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// Fichas técnicas desde el panel (/gestion/fichas): crear/editar/borrar por grupo,
// y la regla de precedencia: una ficha MANUAL no la pisa el SpecsSeeder.
class GestionFichasTest extends TestCase
{
    use RefreshDatabase;

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@viatecno.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function vendedor(bool $puedeProductos = false): User
    {
        return User::create(['name' => 'Vend', 'email' => 'v'.($puedeProductos ? '1' : '0').'@viatecno.com.ar', 'rol' => 'vendedor',
            'puede_productos' => $puedeProductos, 'password' => Hash::make('x')]);
    }

    /** Dos variantes de color del mismo modelo (grupo compartido). */
    private function grupoConVariantes(): array
    {
        $base = ['rubro' => 'PARLANTES', 'categoria' => 'audio', 'grupo' => 'PARLANTES||PARLANTE JBL GO 4',
            'precio_usd' => 0, 'precio_pesos' => 50000, 'stock' => 3, 'disponibilidad' => 'disponible', 'activo' => true];

        return [
            Producto::create(['codigo' => 'GO4N', 'descripcion' => 'PARLANTE JBL GO 4 NEGRO', 'color' => 'negro'] + $base),
            Producto::create(['codigo' => 'GO4R', 'descripcion' => 'PARLANTE JBL GO 4 ROJO', 'color' => 'rojo'] + $base),
        ];
    }

    public function test_requiere_staff(): void
    {
        $this->get(route('gestion.fichas'))->assertRedirect(route('gestion.login'));
    }

    public function test_vendedor_sin_permiso_no_entra_y_con_permiso_si(): void
    {
        $this->actingAs($this->vendedor(false), 'staff');
        $this->get(route('gestion.fichas'))->assertForbidden();

        auth('staff')->logout();

        $this->actingAs($this->vendedor(true), 'staff');
        $this->get(route('gestion.fichas'))->assertOk();
    }

    public function test_crear_ficha_aplica_a_todo_el_grupo_y_queda_manual(): void
    {
        $this->actingAs($this->dev(), 'staff');
        [$negro, $rojo] = $this->grupoConVariantes();

        Livewire::test(GestionFichas::class)
            ->call('editar', $negro->grupo)
            ->set('eTitulo', 'JBL Go 4')
            ->set('eSpecs', "• Tipo de producto: parlante Bluetooth\n• Batería: 7 h")
            ->set('eFuente', 'https://ar.jbl.com/GO4.html')
            ->call('guardar')
            ->assertHasNoErrors();

        foreach ([$negro->refresh(), $rojo->refresh()] as $p) {
            $this->assertSame("• Tipo de producto: parlante Bluetooth\n• Batería: 7 h", $p->descripcion_tecnica);
            $this->assertSame('https://ar.jbl.com/GO4.html', $p->spec_fuente);
            $this->assertSame('JBL Go 4', $p->nombre_comercial);
            $this->assertTrue($p->specs_manual);   // editada a mano ⇒ protegida por defecto
        }
    }

    public function test_la_ficha_exige_specs(): void
    {
        $this->actingAs($this->dev(), 'staff');
        [$negro] = $this->grupoConVariantes();

        Livewire::test(GestionFichas::class)
            ->call('editar', $negro->grupo)
            ->set('eSpecs', '')
            ->call('guardar')
            ->assertHasErrors(['eSpecs']);
    }

    public function test_destildar_manual_permite_que_el_investigador_actualice(): void
    {
        $this->actingAs($this->dev(), 'staff');
        [$negro] = $this->grupoConVariantes();

        Livewire::test(GestionFichas::class)
            ->call('editar', $negro->grupo)
            ->set('eSpecs', '• Tipo de producto: parlante')
            ->set('eManual', false)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertFalse($negro->refresh()->specs_manual);
    }

    public function test_borrar_ficha_limpia_el_grupo(): void
    {
        $this->actingAs($this->dev(), 'staff');
        [$negro, $rojo] = $this->grupoConVariantes();
        Producto::where('grupo', $negro->grupo)->update([
            'descripcion_tecnica' => '• Vieja', 'spec_fuente' => 'https://x.com', 'specs_manual' => true,
        ]);

        Livewire::test(GestionFichas::class)
            ->call('editar', $negro->grupo)
            ->call('borrarFicha');

        foreach ([$negro->refresh(), $rojo->refresh()] as $p) {
            $this->assertNull($p->descripcion_tecnica);
            $this->assertNull($p->spec_fuente);
            $this->assertFalse($p->specs_manual);
        }
    }

    public function test_producto_sin_grupo_se_edita_por_codigo(): void
    {
        $this->actingAs($this->dev(), 'staff');
        $p = Producto::create(['codigo' => 'SOLO1', 'descripcion' => 'NOTEBOOK X', 'rubro' => 'NOTEBOOK',
            'categoria' => 'computacion', 'grupo' => '', 'precio_usd' => 0, 'precio_pesos' => 900000, 'stock' => 1,
            'disponibilidad' => 'disponible', 'activo' => true]);

        Livewire::test(GestionFichas::class)
            ->call('editar', 'SOLO1')
            ->set('eSpecs', '• Tipo de producto: notebook')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('• Tipo de producto: notebook', $p->refresh()->descripcion_tecnica);
    }

    public function test_specs_seeder_respeta_la_ficha_manual(): void
    {
        [$negro, $rojo] = $this->grupoConVariantes();
        Producto::where('grupo', $negro->grupo)->update([
            'descripcion_tecnica' => '• Corregida a mano', 'specs_manual' => true,
        ]);

        $json = tempnam(sys_get_temp_dir(), 'specs');
        file_put_contents($json, json_encode([
            ['grupo' => $negro->grupo, 'found' => true, 'titulo' => 'Otro', 'specs' => '• Investigada', 'fuente' => 'https://y.com'],
        ]));
        SpecsSeeder::$ruta = $json;
        try {
            $this->artisan('db:seed', ['--class' => SpecsSeeder::class]);
        } finally {
            SpecsSeeder::$ruta = null;
            @unlink($json);
        }

        // La manual sobrevive; nada del JSON la pisó.
        $this->assertSame('• Corregida a mano', $negro->refresh()->descripcion_tecnica);
        $this->assertSame('• Corregida a mano', $rojo->refresh()->descripcion_tecnica);
    }

    public function test_specs_seeder_aplica_cuando_no_es_manual(): void
    {
        [$negro] = $this->grupoConVariantes();

        $json = tempnam(sys_get_temp_dir(), 'specs');
        file_put_contents($json, json_encode([
            ['grupo' => $negro->grupo, 'found' => true, 'titulo' => 'JBL Go 4', 'specs' => '• Investigada', 'fuente' => 'https://y.com'],
        ]));
        SpecsSeeder::$ruta = $json;
        try {
            $this->artisan('db:seed', ['--class' => SpecsSeeder::class]);
        } finally {
            SpecsSeeder::$ruta = null;
            @unlink($json);
        }

        $p = $negro->refresh();
        $this->assertSame('• Investigada', $p->descripcion_tecnica);
        $this->assertSame('JBL Go 4', $p->nombre_comercial);
        $this->assertFalse($p->specs_manual);
    }

    public function test_specs_seeder_saca_el_color_del_titulo_si_el_grupo_tiene_varios_colores(): void
    {
        [$negro, $rojo] = $this->grupoConVariantes();
        // Un nombre viejo que este mismo seeder había puesto con el color de la otra variante.
        $negro->update(['nombre_comercial' => 'JBL Go 4 Rojo']);

        $json = tempnam(sys_get_temp_dir(), 'specs');
        file_put_contents($json, json_encode([
            ['grupo' => $negro->grupo, 'found' => true, 'titulo' => 'JBL Go 4 Rojo', 'specs' => '• Investigada', 'fuente' => 'https://y.com'],
        ]));
        SpecsSeeder::$ruta = $json;
        try {
            $this->artisan('db:seed', ['--class' => SpecsSeeder::class]);
        } finally {
            SpecsSeeder::$ruta = null;
            @unlink($json);
        }

        // La web agrega " · Negro" / " · Rojo": el nombre no puede traer el color de otra variante.
        $this->assertSame('JBL Go 4', $negro->refresh()->nombre_comercial);
        $this->assertSame('JBL Go 4', $rojo->refresh()->nombre_comercial);
    }

    /** @dataProvider titulosConColor */
    public function test_sin_color_limpia_los_formatos_de_titulo(string $titulo, string $esperado): void
    {
        $this->assertSame($esperado, SpecsSeeder::sinColor($titulo));
    }

    public static function titulosConColor(): array
    {
        return [
            ['Parlante Ultimate Ears Wonderboom 2 Rojo', 'Parlante Ultimate Ears Wonderboom 2'],
            ['Cargador de auto Tecnocel DF008 22,5W USB y USB-C — gris', 'Cargador de auto Tecnocel DF008 22,5W USB y USB-C'],
            ['Mouse Pad Noga 3D con Gel Apoya Muneca Antideslizante - Violeta', 'Mouse Pad Noga 3D con Gel Apoya Muneca Antideslizante'],
            ['Raptor Inferno Pro X 7.1 Wireless (blanco)', 'Raptor Inferno Pro X 7.1 Wireless'],
            ['Smartwatch Kolke KVR-716 1.91" IP68 con llamadas Bluetooth (plata)', 'Smartwatch Kolke KVR-716 1.91" IP68 con llamadas Bluetooth'],
            ['Auriculares GTC HSG-175 Bluetooth 4.2 Negro/Rojo - Vincha con micrófono', 'Auriculares GTC HSG-175 Bluetooth 4.2 - Vincha con micrófono'],
            ['Logitech K250 - Teclado compacto Bluetooth (rosa, distribución español)', 'Logitech K250 - Teclado compacto Bluetooth (rosa, distribución español)'],
            ['Pasta térmica Halnziye HY880 30 g', 'Pasta térmica Halnziye HY880 30 g'],
        ];
    }

    public function test_filtro_prioridad_muestra_con_foto_y_sin_ficha(): void
    {
        $this->actingAs($this->dev(), 'staff');
        [$negro] = $this->grupoConVariantes();   // sin ficha, sin foto
        $conFoto = Producto::create(['codigo' => 'CF1', 'descripcion' => 'MOUSE LOGITECH M170', 'rubro' => 'MOUSE',
            'categoria' => 'computacion', 'grupo' => 'MOUSE||MOUSE LOGITECH M170', 'foto' => 'productos/cf1.webp',
            'precio_usd' => 0, 'precio_pesos' => 20000, 'stock' => 2, 'disponibilidad' => 'disponible', 'activo' => true]);

        Livewire::test(GestionFichas::class)
            ->set('filtro', 'prioridad')
            ->assertSee('CF1')
            ->assertDontSee('GO4N');
    }
}

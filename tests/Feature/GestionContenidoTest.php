<?php

namespace Tests\Feature;

use App\Livewire\GestionContenido;
use App\Models\User;
use App\Support\Ajustes;
use Database\Seeders\AjusteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class GestionContenidoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AjusteSeeder::class);
        Ajustes::olvidar(); // memo limpio entre tests
    }

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@tecnocel.com.ar', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    public function test_requiere_staff(): void
    {
        $this->get(route('gestion.contenido'))->assertRedirect(route('gestion.login'));
    }

    public function test_edita_datos_de_empresa_y_se_reflejan_en_la_web(): void
    {
        $this->actingAs($this->dev(), 'staff');

        Livewire::test(GestionContenido::class)
            ->set('valores.empresa_email', 'nuevo@tecnocel.com.ar')
            ->set('valores.empresa_direccion', 'San Martín 1000, MDP')
            ->call('guardar')
            ->assertDispatched('guardado');

        Ajustes::olvidar();
        $this->assertSame('nuevo@tecnocel.com.ar', Ajustes::get('empresa_email'));

        // El footer del sitio lo muestra.
        $this->get('/')->assertSee('nuevo@tecnocel.com.ar')->assertSee('San Martín 1000, MDP');
    }

    public function test_toggle_oculta_el_anuncio_de_la_barra(): void
    {
        $this->actingAs($this->dev(), 'staff');

        // Con el anuncio activo, se ve el texto.
        Ajustes::olvidar();
        $this->get('/')->assertSee('Distribuidor mayorista de accesorios · Mar del Plata');

        // Apagar el anuncio (checkbox desmarcado → '' / falsy) lo oculta.
        Livewire::test(GestionContenido::class)
            ->set('valores.barra_activa', false)
            ->call('guardar');

        Ajustes::olvidar();
        $this->assertFalse(Ajustes::bool('barra_activa'));
        $this->get('/')->assertDontSee('Distribuidor mayorista de accesorios · Mar del Plata');
    }

    public function test_modulos_apagados_por_defecto(): void
    {
        $this->assertFalse(Ajustes::bool('modulo_mercadopago'));
        $this->assertFalse(Ajustes::bool('modulo_arca'));
    }

    public function test_seccion_sobre_nosotros_editable(): void
    {
        // Activa por defecto: el texto institucional aparece en la home.
        Ajustes::olvidar();
        $this->get('/')->assertSee('Sobre nosotros')->assertSee('distribuidores mayoristas', false);

        // El Dev la edita y se refleja.
        $this->actingAs($this->dev(), 'staff');
        Livewire::test(GestionContenido::class)
            ->set('valores.institucional_titulo', 'Quiénes somos')
            ->set('valores.institucional_texto', 'Texto institucional nuevo de prueba.')
            ->call('guardar');

        Ajustes::olvidar();
        auth('staff')->logout();
        $this->get('/')->assertSee('Quiénes somos')->assertSee('Texto institucional nuevo de prueba.');
    }

    public function test_popup_acepta_imagen(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($this->dev(), 'staff');

        Livewire::test(GestionContenido::class)
            ->set('valores.popup_activo', true)
            ->set('valores.popup_titulo', 'Con imagen')
            ->set('fotos.popup_imagen', \Illuminate\Http\UploadedFile::fake()->image('promo.jpg', 800, 400))
            ->call('guardar')
            ->assertHasNoErrors();

        Ajustes::olvidar();
        $ruta = Ajustes::get('popup_imagen');
        $this->assertNotNull($ruta);
        $this->assertStringEndsWith('.webp', $ruta);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($ruta);
    }

    public function test_popup_se_muestra_solo_si_esta_activo(): void
    {
        // Apagado por defecto: no aparece en la home.
        Ajustes::olvidar();
        $this->get('/')->assertDontSee('popup_titulo')->assertDontSee('¡Envío bonificado!');

        // El Dev lo activa y edita desde el panel.
        $this->actingAs($this->dev(), 'staff');
        Livewire::test(GestionContenido::class)
            ->set('valores.popup_activo', true)
            ->set('valores.popup_titulo', 'Promo de prueba')
            ->set('valores.popup_mensaje', 'Mensaje de la promo')
            ->call('guardar');

        // Ahora se renderiza en la home (lo muestra/oculta Alpine en el cliente).
        Ajustes::olvidar();
        auth('staff')->logout();
        $this->get('/')->assertSee('Promo de prueba')->assertSee('Mensaje de la promo');
    }
}

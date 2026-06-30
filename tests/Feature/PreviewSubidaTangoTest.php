<?php

namespace Tests\Feature;

use App\Livewire\PreviewSubidaTango;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use App\Support\Tango\ContextoTango;
use App\Support\Tango\TangoBridge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// FASE F · Pieza 4 — vista previa del SQL de subida a Tango (sin escribir).
// El contexto (vendedor/transporte/talonario) se lee EN VIVO de GVA14; en los tests
// se inyecta un TangoBridge FALSO (no toca Tango).
class PreviewSubidaTangoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Bridge falso: contextoCliente devuelve EXACTAMENTE $ctx (null = simula "no se pudo
     * leer GVA14"). No define proximoNumero/exec porque la preview no los usa.
     */
    private function fakeBridge(?ContextoTango $ctx): TangoBridge
    {
        return new class($ctx) extends TangoBridge
        {
            public function __construct(public ?ContextoTango $ctx) {}

            public function contextoCliente(string $base, string $codClient): ?ContextoTango
            {
                return $this->ctx;
            }
        };
    }

    /** Inyecta el bridge falso con un contexto leído OK (default: vendedor 09, RI). */
    private function usarBridge(?ContextoTango $ctx = null): void
    {
        $ctx ??= new ContextoTango(codVended: '09', codTransp: '0', idCategoriaIva: 1);
        $this->app->instance(TangoBridge::class, $this->fakeBridge($ctx));
    }

    /** Inyecta un bridge que NO puede leer GVA14 (contextoCliente -> null). */
    private function usarBridgeSinLectura(): void
    {
        $this->app->instance(TangoBridge::class, $this->fakeBridge(null));
    }

    private function dev(): User
    {
        return User::create(['name' => 'Dev', 'email' => 'dev@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
    }

    private function vendedor(): User
    {
        return User::create(['name' => 'V', 'email' => 'v@t.com', 'rol' => 'vendedor', 'cod_vended' => '02', 'password' => Hash::make('x')]);
    }

    private function pedidoConSplit(): Pedido
    {
        Cliente::create(['cod_client' => '00050', 'razon_social' => 'CLIENTE', 'cuit' => '20000000505',
            'cod_vended' => '09', 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);

        $p = Pedido::create(['numero' => 'P-00050', 'cliente_id' => 1, 'cod_client' => '00050',
            'razon_social' => 'CLIENTE', 'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => 'en_armado']);
        $p->lineas()->create(['codigo' => 'CAB01', 'descripcion' => 'CABLE', 'rubro' => 'CABLES',
            'cantidad' => 10, 'cant_marcas' => 6, 'cant_tecnocel' => 4, 'precio_usd' => 1, 'precio_pesos' => 1000, 'subtotal' => 10000]);

        return $p;
    }

    public function test_solo_dev_ve_el_preview(): void
    {
        $this->usarBridge();
        $this->actingAs($this->vendedor(), 'staff');
        Livewire::test(PreviewSubidaTango::class, ['pedido' => $this->pedidoConSplit()])->assertStatus(403);
    }

    public function test_muestra_el_sql_de_ambas_bases_en_split(): void
    {
        $this->usarBridge();
        $this->actingAs($this->dev(), 'staff');

        Livewire::test(PreviewSubidaTango::class, ['pedido' => $this->pedidoConSplit()])
            ->assertOk()
            ->assertSee('MARCAS_TECNOLOGIA_SRL.dbo.GVA21')
            ->assertSee('TECNOCEL.dbo.GVA21')
            ->assertSee('GVA03')
            ->assertSee('09');   // cod_vended del cliente (leído en vivo de GVA14)
    }

    public function test_numero_se_muestra_como_placeholder_no_ceros(): void
    {
        $this->usarBridge();
        $this->actingAs($this->dev(), 'staff');

        $c = Livewire::test(PreviewSubidaTango::class, ['pedido' => $this->pedidoConSplit()]);
        $c->assertSee('asigna Tango');               // etiqueta del número
        $c->assertDontSee('0000000000000');          // no el placeholder crudo de ceros
    }

    public function test_pedido_solo_marcas_muestra_una_base(): void
    {
        $this->usarBridge();
        $this->actingAs($this->dev(), 'staff');
        Cliente::create(['cod_client' => '00060', 'razon_social' => 'C2', 'cuit' => '20000000606',
            'cod_vended' => '02', 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
        $p = Pedido::create(['numero' => 'P-00060', 'cliente_id' => 1, 'cod_client' => '00060',
            'razon_social' => 'C2', 'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => 'en_armado']);
        $p->lineas()->create(['codigo' => 'X1', 'descripcion' => 'ART', 'rubro' => 'CABLES',
            'cantidad' => 5, 'precio_usd' => 1, 'precio_pesos' => 500, 'subtotal' => 2500]);

        Livewire::test(PreviewSubidaTango::class, ['pedido' => $p])
            ->assertSee('MARCAS_TECNOLOGIA_SRL.dbo.GVA21')
            ->assertDontSee('TECNOCEL.dbo.GVA21');
    }

    /**
     * El talonario de la preview refleja la categoría de IVA REAL del cliente (GVA14),
     * no un default. Antes la preview hardcodeaba RI -> talonario 1 y podía diferir
     * de lo que escribía la Pieza 5. Cliente con id_categoria_iva=9 -> talonario 10 en Marcas.
     */
    public function test_talonario_refleja_la_categoria_iva_viva(): void
    {
        // Cliente con categoría de IVA 9 -> en Marcas el talonario es 10 (no el default RI=1).
        $this->usarBridge(new ContextoTango(codVended: '09', codTransp: '0', idCategoriaIva: 9));
        $this->actingAs($this->dev(), 'staff');

        Livewire::test(PreviewSubidaTango::class, ['pedido' => $this->pedidoConSplit()])
            ->assertSee('talonario')
            ->assertSeeHtml('>10</span>');   // talonario 10 mostrado (categoría 9 viva, no el default 1)
    }

    /** Si no se puede leer GVA14 en vivo, la preview avisa que el contexto es provisional. */
    public function test_avisa_cuando_no_puede_leer_gva14(): void
    {
        // contextoCliente devuelve null -> la preview cae a contexto provisional y lo avisa.
        $this->usarBridgeSinLectura();
        $this->actingAs($this->dev(), 'staff');

        Livewire::test(PreviewSubidaTango::class, ['pedido' => $this->pedidoConSplit()])
            ->assertSee('provisional')
            ->assertSee('No se pudo leer el cliente en Tango');
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\ClienteRmas;
use App\Livewire\GestionRmas;
use App\Models\Cliente;
use App\Models\Rma;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaLinea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RmaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();   // que ningún aviso (Telegram) salga de verdad en los tests
    }

    private function cliente(string $cod, string $codVended = '02'): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => "CLI {$cod}", 'cuit' => '20' . $cod,
            'cod_vended' => $codVended, 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
    }

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'Staff', 'email' => "s{$n}@t.com", 'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);
    }

    /** Crea una factura (Venta + renglones) para el cliente. $lineas = [[cod, desc, cant], ...]. */
    private function factura(Cliente $cli, string $nComp, string $fecha, array $lineas): Venta
    {
        $v = Venta::create(['empresa' => 'marcas', 'cod_client' => $cli->cod_client, 'cod_vended' => $cli->cod_vended,
            'fecha_emis' => $fecha, 't_comp' => 'FAC', 'n_comp' => $nComp,
            'importe' => 1000, 'importe_iva' => 210, 'importe_neto' => 790, 'signo' => 1]);
        foreach ($lineas as [$cod, $desc, $cant]) {
            VentaLinea::create(['empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => $nComp,
                'cod_articu' => $cod, 'descripcion' => $desc, 'cantidad' => $cant, 'precio' => 10, 'importe' => 10 * $cant]);
        }
        return $v;
    }

    /** RMA con una línea, ya en la base (para los tests del flujo del staff). */
    private function rmaConLinea(string $cod, string $codVended, string $estado = 'solicitada'): Rma
    {
        $cli = $this->cliente($cod, $codVended);
        $rma = Rma::create(['numero' => Rma::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => $cod,
            'razon_social' => "CLI {$cod}", 'cod_vended' => $codVended, 'empresa' => 'marcas', 't_comp' => 'FAC',
            'n_comp' => 'F-' . $cod, 'fecha_factura' => now()->toDateString(), 'estado' => $estado]);
        $rma->lineas()->create(['cod_articu' => 'CABLEX', 'descripcion' => 'Cable X', 'cantidad' => 1, 'cant_facturada' => 2,
            'motivo_cat' => 'falla', 'motivo_texto' => 'no anda', 'resolucion_pref' => 'reemplazo']);
        return $rma;
    }

    public function test_cliente_solicita_atado_a_factura_real(): void
    {
        $cli = $this->cliente('00001');
        $v = $this->factura($cli, 'F-100', now()->toDateString(), [['CABLEX', 'Cable USB-C', 5]]);

        Livewire::actingAs($cli, 'web');
        Livewire::test(ClienteRmas::class)
            ->call('abrir')
            ->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)
            ->set('sel.CABLEX.cant', 2)
            ->set('sel.CABLEX.cat', 'equivocado')
            ->set('sel.CABLEX.texto', 'Llegó otro modelo')
            ->set('sel.CABLEX.resol', 'reemplazo')
            ->call('solicitar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('rmas', ['cod_client' => '00001', 'n_comp' => 'F-100', 'estado' => 'solicitada']);
        $this->assertDatabaseHas('rma_lineas', ['cod_articu' => 'CABLEX', 'cantidad' => 2, 'motivo_cat' => 'equivocado', 'resolucion_pref' => 'reemplazo']);
    }

    public function test_no_puede_reclamar_mas_de_lo_facturado(): void
    {
        $cli = $this->cliente('00002');
        $v = $this->factura($cli, 'F-200', now()->toDateString(), [['CABLEX', 'Cable', 3]]);

        Livewire::actingAs($cli, 'web');
        Livewire::test(ClienteRmas::class)
            ->call('abrir')->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)
            ->set('sel.CABLEX.cant', 5)            // pide más de lo facturado (3)
            ->set('sel.CABLEX.cat', 'equivocado')
            ->set('sel.CABLEX.texto', 'quiero devolver de mas')
            ->call('solicitar')
            ->assertHasErrors('sel.CABLEX.cant');

        $this->assertDatabaseCount('rmas', 0);
    }

    public function test_doble_reclamo_descuenta_lo_ya_reclamado(): void
    {
        $cli = $this->cliente('00003');
        $v = $this->factura($cli, 'F-300', now()->toDateString(), [['CABLEX', 'Cable', 2]]);

        Livewire::actingAs($cli, 'web');
        // Primer reclamo: 1 unidad (ok, queda 1 reclamable).
        Livewire::test(ClienteRmas::class)
            ->call('abrir')->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)->set('sel.CABLEX.cant', 1)
            ->set('sel.CABLEX.cat', 'equivocado')->set('sel.CABLEX.texto', 'una unidad')
            ->call('solicitar')->assertHasNoErrors();

        // Segundo reclamo: 2 unidades, pero ya solo queda 1 -> error.
        Livewire::test(ClienteRmas::class)
            ->call('abrir')->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)->set('sel.CABLEX.cant', 2)
            ->set('sel.CABLEX.cat', 'equivocado')->set('sel.CABLEX.texto', 'otra vez')
            ->call('solicitar')->assertHasErrors('sel.CABLEX.cant');

        $this->assertDatabaseCount('rmas', 1);
    }

    public function test_factura_fuera_de_plazo_no_se_puede_reclamar(): void
    {
        $cli = $this->cliente('00004');
        // Factura de hace 40 días; 'equivocado' usa el plazo corto (15 días por defecto).
        $v = $this->factura($cli, 'F-400', now()->subDays(40)->toDateString(), [['CABLEX', 'Cable', 2]]);

        Livewire::actingAs($cli, 'web');
        Livewire::test(ClienteRmas::class)
            ->call('abrir')->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)->set('sel.CABLEX.cant', 1)
            ->set('sel.CABLEX.cat', 'equivocado')->set('sel.CABLEX.texto', 'tarde')
            ->call('solicitar')
            ->assertHasErrors('sel.CABLEX.cat');

        $this->assertDatabaseCount('rmas', 0);
    }

    public function test_foto_obligatoria_si_es_falla(): void
    {
        Storage::fake('public');
        $cli = $this->cliente('00005');
        $v = $this->factura($cli, 'F-500', now()->toDateString(), [['CABLEX', 'Cable', 2]]);

        Livewire::actingAs($cli, 'web');

        // Falla sin foto -> error.
        Livewire::test(ClienteRmas::class)
            ->call('abrir')->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)->set('sel.CABLEX.cant', 1)
            ->set('sel.CABLEX.cat', 'falla')->set('sel.CABLEX.texto', 'no enciende')
            ->call('solicitar')
            ->assertHasErrors('fotos');
        $this->assertDatabaseCount('rmas', 0);

        // Falla con foto -> ok.
        Livewire::test(ClienteRmas::class)
            ->call('abrir')->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)->set('sel.CABLEX.cant', 1)
            ->set('sel.CABLEX.cat', 'falla')->set('sel.CABLEX.texto', 'no enciende')
            ->set('fotos', [UploadedFile::fake()->image('falla.jpg')])
            ->call('solicitar')
            ->assertHasNoErrors();
        $this->assertDatabaseCount('rmas', 1);
    }

    public function test_vendedor_ve_solo_las_de_sus_clientes(): void
    {
        $mia = $this->rmaConLinea('00010', '02');
        $ajena = $this->rmaConLinea('00020', '10');

        $this->actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(GestionRmas::class)
            ->assertSee($mia->numero)
            ->assertDontSee($ajena->numero);
    }

    public function test_no_dev_no_puede_gestionar(): void
    {
        $r = $this->rmaConLinea('00011', '02');
        $this->actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(GestionRmas::class)->call('gestionar', $r->id)->assertForbidden();
    }

    public function test_flujo_completo_autorizar_recibir_resolver(): void
    {
        $r = $this->rmaConLinea('00012', '02');
        $lineaId = $r->lineas->first()->id;

        $this->actingAs($this->staff('dev'), 'staff');

        // Autorizar.
        Livewire::test(GestionRmas::class)->call('gestionar', $r->id)->call('autorizar')->assertHasNoErrors();
        $this->assertSame('autorizada', $r->fresh()->estado);

        // Recibir el producto físicamente.
        Livewire::test(GestionRmas::class)->call('gestionar', $r->id)->call('marcarRecibida')->assertHasNoErrors();
        $r->refresh();
        $this->assertSame('recibida', $r->estado);
        $this->assertNotNull($r->recibido_at);

        // Resolver con la resolución final por línea.
        Livewire::test(GestionRmas::class)
            ->call('gestionar', $r->id)
            ->set("eResol.{$lineaId}", 'nota_credito')
            ->set('eNota', 'Sin stock, va NC')
            ->set('eRef', 'NC A 0001-00000001')   // referencia obligatoria al resolver
            ->call('resolver')
            ->assertHasNoErrors();

        $r->refresh();
        $this->assertSame('resuelta', $r->estado);
        $this->assertNotNull($r->resuelto_at);
        $this->assertSame('nota_credito', $r->lineas->first()->resolucion_final);
    }

    public function test_rechazar_exige_motivo(): void
    {
        $r = $this->rmaConLinea('00013', '02');
        $this->actingAs($this->staff('dev'), 'staff');

        // Sin nota -> error, no cambia el estado.
        Livewire::test(GestionRmas::class)->call('gestionar', $r->id)->call('rechazar')->assertHasErrors('eNota');
        $this->assertSame('solicitada', $r->fresh()->estado);

        // Con motivo -> rechazada.
        Livewire::test(GestionRmas::class)->call('gestionar', $r->id)->set('eNota', 'No corresponde')->call('rechazar')->assertHasNoErrors();
        $this->assertSame('rechazada', $r->fresh()->estado);
    }

    public function test_limite_de_reclamos_abiertos(): void
    {
        $cli = $this->cliente('00014');
        // 5 reclamos abiertos (límite por defecto = 5).
        for ($i = 0; $i < 5; $i++) {
            Rma::create(['numero' => Rma::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => $cli->cod_client,
                'razon_social' => 'CLI', 'cod_vended' => '02', 'estado' => 'solicitada']);
        }
        $v = $this->factura($cli, 'F-600', now()->toDateString(), [['CABLEX', 'Cable', 2]]);

        Livewire::actingAs($cli, 'web');
        Livewire::test(ClienteRmas::class)
            ->call('abrir')->call('elegir', $v->id)
            ->set('sel.CABLEX.on', true)->set('sel.CABLEX.cant', 1)
            ->set('sel.CABLEX.cat', 'equivocado')->set('sel.CABLEX.texto', 'otra mas')
            ->call('solicitar')
            ->assertHasErrors('form');

        $this->assertDatabaseCount('rmas', 5); // no se creó la sexta
    }
}

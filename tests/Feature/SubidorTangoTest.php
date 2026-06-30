<?php

namespace Tests\Feature;

use App\Livewire\PreviewSubidaTango;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\User;
use App\Support\Tango\ContextoTango;
use App\Support\Tango\SubidorTango;
use App\Support\Tango\TangoBridge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

// FASE F · Pieza 5 — subida real a Tango. Se usa un TangoBridge FALSO (no toca Tango).
class SubidorTangoTest extends TestCase
{
    use RefreshDatabase;

    /** Bridge falso configurable (no toca Tango). */
    private function fakeBridge(bool $execOk = true): TangoBridge
    {
        return new class($execOk) extends TangoBridge
        {
            public array $execCalls = [];

            public function __construct(public bool $execOk = true) {}

            public function contextoCliente(string $base, string $codClient): ?ContextoTango
            {
                return new ContextoTango(codVended: '09', codTransp: '0', idCategoriaIva: 1);
            }

            public function proximoNumero(string $base): ?int
            {
                return $base === 'marcas' ? 500004668 : 500000597;
            }

            public function exec(string $base, string $sql): array
            {
                $this->execCalls[] = $base;

                return $this->execOk ? ['ok' => true, 'affected' => 3] : ['ok' => false, 'error' => 'boom'];
            }
        };
    }

    private function pedidoSplit(): Pedido
    {
        Cliente::create(['cod_client' => '00050', 'razon_social' => 'C', 'cuit' => '20000000505',
            'cod_vended' => '09', 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
        $p = Pedido::create(['numero' => 'P-00050', 'cliente_id' => 1, 'cod_client' => '00050',
            'razon_social' => 'C', 'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => 'en_armado']);
        $p->lineas()->create(['codigo' => 'CAB01', 'descripcion' => 'CABLE', 'rubro' => 'CABLES',
            'cantidad' => 10, 'cant_marcas' => 6, 'cant_tecnocel' => 4, 'precio_usd' => 1, 'precio_pesos' => 1000, 'subtotal' => 10000]);

        return $p;
    }

    public function test_deshabilitado_no_escribe(): void
    {
        config(['tango.write_enabled' => false]);
        $fake = $this->fakeBridge();
        $r = (new SubidorTango($fake))->subir($this->pedidoSplit());

        $this->assertFalse($r['ok']);
        $this->assertSame([], $fake->execCalls);   // no tocó Tango
    }

    public function test_sube_split_y_pone_candado(): void
    {
        config(['tango.write_enabled' => true]);
        $fake = $this->fakeBridge();
        $p = $this->pedidoSplit();

        $r = (new SubidorTango($fake))->subir($p);

        $this->assertTrue($r['ok']);
        $this->assertEqualsCanonicalizing(['marcas', 'tecnocel'], $fake->execCalls);
        $p->refresh();
        $this->assertNotNull($p->subido_tango_at);
        $this->assertSame(' 0000500004668', $p->tango_nro_marcas);
        $this->assertSame(' 0000500000597', $p->tango_nro_tecnocel);
        $this->assertTrue($p->subidoATango());
    }

    public function test_error_de_exec_no_pone_candado(): void
    {
        config(['tango.write_enabled' => true]);
        $p = $this->pedidoSplit();

        $r = (new SubidorTango($this->fakeBridge(execOk: false)))->subir($p);

        $this->assertFalse($r['ok']);
        $p->refresh();
        $this->assertNull($p->subido_tango_at);
        $this->assertNull($p->tango_nro_marcas);
    }

    public function test_idempotente_no_reinserta_base_ya_subida(): void
    {
        config(['tango.write_enabled' => true]);
        $fake = $this->fakeBridge();
        $p = $this->pedidoSplit();
        $p->update(['tango_nro_marcas' => ' 0000500004600']);   // Marcas ya estaba

        (new SubidorTango($fake))->subir($p);

        $this->assertSame(['tecnocel'], $fake->execCalls);   // solo insertó la base que faltaba
        $this->assertNotNull($p->fresh()->subido_tango_at);
    }

    public function test_split_no_escribe_nada_si_una_base_no_resuelve(): void
    {
        config(['tango.write_enabled' => true]);

        // Bridge que falla la lectura de contexto en TECNOCEL (cliente no está en su GVA14).
        $fake = new class extends TangoBridge
        {
            public array $execCalls = [];

            public function contextoCliente(string $base, string $codClient): ?ContextoTango
            {
                return $base === 'tecnocel' ? null : new ContextoTango(codVended: '09');
            }

            public function proximoNumero(string $base): ?int
            {
                return 500004668;
            }

            public function exec(string $base, string $sql): array
            {
                $this->execCalls[] = $base;

                return ['ok' => true, 'affected' => 3];
            }
        };

        $p = $this->pedidoSplit();
        $r = (new SubidorTango($fake))->subir($p);

        $this->assertFalse($r['ok']);
        $this->assertSame([], $fake->execCalls);          // pre-flight abortó: NO escribió Marcas
        $p->refresh();
        $this->assertNull($p->tango_nro_marcas);
        $this->assertNull($p->tango_nro_tecnocel);
        $this->assertNull($p->subido_tango_at);
    }

    public function test_no_resube_si_ya_subido(): void
    {
        config(['tango.write_enabled' => true]);
        $fake = $this->fakeBridge();
        $p = $this->pedidoSplit();
        $p->update(['subido_tango_at' => now()]);

        $r = (new SubidorTango($fake))->subir($p);

        $this->assertFalse($r['ok']);
        $this->assertSame([], $fake->execCalls);
    }

    public function test_boton_subir_desde_el_preview(): void
    {
        config(['tango.write_enabled' => true]);
        $fake = $this->fakeBridge();
        $this->app->instance(TangoBridge::class, $fake);

        $dev = User::create(['name' => 'Dev', 'email' => 'd@t.com', 'rol' => 'dev', 'password' => Hash::make('x')]);
        $this->actingAs($dev, 'staff');
        $p = $this->pedidoSplit();

        Livewire::test(PreviewSubidaTango::class, ['pedido' => $p])
            ->call('subir')
            ->assertSet('resultado.ok', true);

        $this->assertNotNull($p->fresh()->subido_tango_at);
    }
}

<?php

namespace Tests\Feature;

use App\Support\Tango\ContextoTango;
use App\Support\Tango\RegistroSubidas;
use App\Support\Tango\TangoBridge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// Mitad B — comando del AGENTE LAN. Bridge a Tango FALSO + web mockeada (Http::fake).
class SubirPendientesTangoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'tango.write_enabled'    => true,
            'services.agente.token'  => 'T',
            'services.agente.web_url' => 'http://web.test',
        ]);
        @unlink(storage_path('app/tango-subidas.json'));
        $this->app->instance(TangoBridge::class, $this->fakeBridge());
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/tango-subidas.json'));
        parent::tearDown();
    }

    private function fakeBridge(): TangoBridge
    {
        return new class extends TangoBridge
        {
            public array $execCalls = [];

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

                return ['ok' => true, 'affected' => 1];
            }
        };
    }

    private function payload(): array
    {
        return [
            'id' => 7, 'numero' => 'P-00007', 'cod_client' => '00050', 'razon_social' => 'C',
            'dolar' => 1450, 'iva_quitado' => null, 'descuento_porcentaje' => null, 'cupon_codigo' => null,
            'tango_nro_marcas' => null, 'tango_nro_tecnocel' => null,
            'lineas' => [[
                'codigo' => 'CAB01', 'descripcion' => 'CABLE', 'rubro' => 'CABLES',
                'cantidad' => 10, 'cant_marcas' => 6, 'cant_tecnocel' => 4,
                'precio_usd' => 1, 'precio_pesos' => 1000, 'subtotal' => 10000,
            ]],
        ];
    }

    public function test_sube_split_y_reporta_ambas_bases(): void
    {
        Http::fake([
            'web.test/api/agente/pedidos-pendientes' => Http::response(['pedidos' => [$this->payload()]]),
            'web.test/api/agente/pedidos/*/subido'   => Http::response(['ok' => true, 'subido' => true]),
        ]);

        $this->artisan('tango:subir-pendientes')->assertSuccessful();

        $this->assertEqualsCanonicalizing(['marcas', 'tecnocel'], app(TangoBridge::class)->execCalls);

        // Reportó cada base con el nº formateado (espacio inicial preservado).
        Http::assertSent(fn ($req) => str_contains($req->url(), '/pedidos/7/subido')
            && $req['base'] === 'marcas' && $req['nro'] === ' 0000500004668');
        Http::assertSent(fn ($req) => str_contains($req->url(), '/pedidos/7/subido')
            && $req['base'] === 'tecnocel' && $req['nro'] === ' 0000500000597');

        $this->assertSame([], (new RegistroSubidas())->pendientes());   // todo confirmado
    }

    public function test_si_falla_la_confirmacion_queda_en_el_diario(): void
    {
        Http::fake([
            'web.test/api/agente/pedidos-pendientes' => Http::response(['pedidos' => [$this->payload()]]),
            'web.test/api/agente/pedidos/*/subido'   => Http::response([], 500),
        ]);

        $this->artisan('tango:subir-pendientes')->assertSuccessful();

        // Se escribió a Tango pero la web no confirmó → queda anotado para re-reportar.
        $this->assertCount(2, (new RegistroSubidas())->pendientes());
    }

    public function test_no_reinserta_base_que_la_web_ya_tiene(): void
    {
        $payload = $this->payload();
        $payload['tango_nro_marcas'] = ' 0000500004600';   // Marcas ya estaba en la web

        Http::fake([
            'web.test/api/agente/pedidos-pendientes' => Http::response(['pedidos' => [$payload]]),
            'web.test/api/agente/pedidos/*/subido'   => Http::response(['ok' => true]),
        ]);

        $this->artisan('tango:subir-pendientes')->assertSuccessful();

        $this->assertSame(['tecnocel'], app(TangoBridge::class)->execCalls);   // solo escribió la que faltaba
    }

    public function test_deshabilitado_no_corre(): void
    {
        config(['tango.write_enabled' => false]);
        $this->artisan('tango:subir-pendientes')->assertFailed();
    }
}

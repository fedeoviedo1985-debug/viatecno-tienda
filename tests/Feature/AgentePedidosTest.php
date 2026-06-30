<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

// Mitad B del puente — lado web: el agente pollea pendientes y reporta el nº por base.
class AgentePedidosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.agente.token' => 'TESTTOKEN']);
    }

    private function pedido(string $cod = '00050', int $marcas = 6, int $tecnocel = 4): Pedido
    {
        $cli = Cliente::firstOrCreate(['cod_client' => $cod], ['razon_social' => 'C', 'cuit' => '2000000050' . substr($cod, -1),
            'cod_vended' => '09', 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
        $p = Pedido::create(['numero' => 'P-' . $cod, 'cliente_id' => $cli->id, 'cod_client' => $cod, 'razon_social' => 'C',
            'dolar' => 1450, 'total' => 0, 'unidades' => 0, 'estado' => 'en_armado']);
        $p->lineas()->create(['codigo' => 'CAB01', 'descripcion' => 'CABLE', 'rubro' => 'CABLES',
            'cantidad' => $marcas + $tecnocel, 'cant_marcas' => $marcas, 'cant_tecnocel' => $tecnocel,
            'precio_usd' => 1, 'precio_pesos' => 1000, 'subtotal' => ($marcas + $tecnocel) * 1000]);

        return $p;
    }

    private function token(): array
    {
        return ['Authorization' => 'Bearer TESTTOKEN'];
    }

    public function test_pendientes_requiere_token(): void
    {
        $this->getJson('/api/agente/pedidos-pendientes')->assertStatus(401);
    }

    public function test_pendientes_lista_solo_los_solicitados(): void
    {
        $solicitado = $this->pedido('00050');
        $solicitado->solicitarSubidaTango();

        $this->pedido('00051');                                   // no solicitado

        $yaSubido = $this->pedido('00052');
        $yaSubido->solicitarSubidaTango();
        $yaSubido->update(['subido_tango_at' => now()]);          // ya tiene candado

        $r = $this->getJson('/api/agente/pedidos-pendientes', $this->token())->assertOk();

        $r->assertJsonCount(1, 'pedidos');
        $this->assertSame($solicitado->id, $r->json('pedidos.0.id'));
        $this->assertSame('00050', $r->json('pedidos.0.cod_client'));
        $this->assertSame('CAB01', $r->json('pedidos.0.lineas.0.codigo'));
        $this->assertSame(6, $r->json('pedidos.0.lineas.0.cant_marcas'));
    }

    public function test_marcar_subido_split_pone_candado_al_completar(): void
    {
        $p = $this->pedido('00050', marcas: 6, tecnocel: 4);     // split → 2 bases
        $p->solicitarSubidaTango();

        // Primera base: todavía sin candado.
        $r1 = $this->postJson("/api/agente/pedidos/{$p->id}/subido", ['base' => 'marcas', 'nro' => ' 0000500004668'], $this->token())->assertOk();
        $this->assertFalse($r1->json('subido'));
        $this->assertSame(' 0000500004668', $p->fresh()->tango_nro_marcas);

        // Sigue pendiente para el agente.
        $this->getJson('/api/agente/pedidos-pendientes', $this->token())->assertJsonCount(1, 'pedidos');

        // Segunda base: completa → candado.
        $r2 = $this->postJson("/api/agente/pedidos/{$p->id}/subido", ['base' => 'tecnocel', 'nro' => ' 0000500000597'], $this->token())->assertOk();
        $this->assertTrue($r2->json('subido'));
        $this->assertNotNull($p->fresh()->subido_tango_at);

        // Ya no aparece como pendiente.
        $this->getJson('/api/agente/pedidos-pendientes', $this->token())->assertJsonCount(0, 'pedidos');
    }

    public function test_base_unica_pone_candado_de_una(): void
    {
        $p = $this->pedido('00050', marcas: 10, tecnocel: 0);     // solo Marcas
        $p->solicitarSubidaTango();

        $r = $this->postJson("/api/agente/pedidos/{$p->id}/subido", ['base' => 'marcas', 'nro' => ' 0000500004668'], $this->token())->assertOk();
        $this->assertTrue($r->json('subido'));
        $this->assertNotNull($p->fresh()->subido_tango_at);
    }

    public function test_no_pisa_numero_ya_guardado(): void
    {
        $p = $this->pedido('00050', marcas: 10, tecnocel: 0);
        $p->update(['tango_nro_marcas' => ' 0000500004600']);

        $this->postJson("/api/agente/pedidos/{$p->id}/subido", ['base' => 'marcas', 'nro' => ' 0000599999999'], $this->token())->assertOk();

        $this->assertSame(' 0000500004600', $p->fresh()->tango_nro_marcas);   // se mantiene el original
    }

    public function test_valida_base(): void
    {
        $p = $this->pedido('00050');
        $this->postJson("/api/agente/pedidos/{$p->id}/subido", ['base' => 'otra', 'nro' => 'x'], $this->token())->assertStatus(422);
    }
}

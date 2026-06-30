<?php

namespace Tests\Feature;

use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgenteSyncTest extends TestCase
{
    use RefreshDatabase;

    private ?string $backup = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.agente.token' => 'TESTTOKEN']);
        // El controller escribe en el productos.json real → lo respaldo y restauro.
        $ruta = database_path('seeders/data/productos.json');
        $this->backup = is_file($ruta) ? file_get_contents($ruta) : null;
    }

    protected function tearDown(): void
    {
        $ruta = database_path('seeders/data/productos.json');
        if ($this->backup !== null) {
            file_put_contents($ruta, $this->backup);
        } else {
            @unlink($ruta);
        }
        parent::tearDown();
    }

    private function payload(): string
    {
        return json_encode([[
            'codigo' => 'TST1', 'rubro' => 'SILICON CASE',
            'descripcion' => 'SILICON CASE TEST NEGRO', 'precio_usd' => 1.5, 'stock' => 3, 'flag' => 'Stock',
        ]]);
    }

    private function enviar(string $dataset, string $body, ?string $token = 'TESTTOKEN', bool $gzip = false)
    {
        $server = ['CONTENT_TYPE' => 'application/octet-stream'];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }
        if ($gzip) {
            $server['HTTP_X_SYNC_GZIP'] = '1';
        }

        return $this->call('POST', "/api/agente/sync/{$dataset}", [], [], [], $server, $body);
    }

    public function test_sin_token_rechaza(): void
    {
        $this->enviar('productos', $this->payload(), token: null)->assertStatus(401);
    }

    public function test_token_invalido_rechaza(): void
    {
        $this->enviar('productos', $this->payload(), token: 'MALO')->assertStatus(401);
    }

    public function test_dataset_desconocido(): void
    {
        $this->enviar('cualquiera', $this->payload())->assertStatus(422);
    }

    public function test_body_vacio_no_aplica(): void
    {
        $this->enviar('productos', '')->assertStatus(422);
        $this->assertSame(0, Producto::count());
    }

    public function test_carga_productos_ok(): void
    {
        $r = $this->enviar('productos', $this->payload());

        $r->assertOk()->assertJson(['ok' => true, 'dataset' => 'productos']);
        $this->assertDatabaseHas('productos', ['codigo' => 'TST1', 'rubro' => 'SILICON CASE']);
        $this->assertSame(1, $r->json('filas'));
    }

    public function test_carga_gzip_ok(): void
    {
        $r = $this->enviar('productos', gzencode($this->payload()), gzip: true);

        $r->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseHas('productos', ['codigo' => 'TST1']);
    }

    public function test_backup_sin_token_rechaza(): void
    {
        $this->get('/api/agente/backup')->assertStatus(401);
    }

    public function test_backup_404_si_no_hay(): void
    {
        @unlink(storage_path('app/backups/latest.sql.gz'));
        $this->withHeaders(['Authorization' => 'Bearer TESTTOKEN'])->get('/api/agente/backup')->assertStatus(404);
    }

    public function test_backup_descarga_con_token(): void
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents("{$dir}/latest.sql.gz", gzencode('dump de prueba'));

        $this->withHeaders(['Authorization' => 'Bearer TESTTOKEN'])->get('/api/agente/backup')->assertOk();

        @unlink("{$dir}/latest.sql.gz");
    }

    public function test_backup_fotos_sin_token_rechaza(): void
    {
        $this->get('/api/agente/backup-fotos')->assertStatus(401);
    }

    public function test_backup_fotos_404_si_no_hay(): void
    {
        @unlink(storage_path('app/backups/fotos-latest.tgz'));
        $this->withHeaders(['Authorization' => 'Bearer TESTTOKEN'])->get('/api/agente/backup-fotos')->assertStatus(404);
    }

    public function test_backup_fotos_descarga_con_token(): void
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents("{$dir}/fotos-latest.tgz", gzencode('tar de prueba'));

        $this->withHeaders(['Authorization' => 'Bearer TESTTOKEN'])->get('/api/agente/backup-fotos')->assertOk();

        @unlink("{$dir}/fotos-latest.tgz");
    }

    public function test_json_truncado_se_rechaza(): void
    {
        // Empieza bien con "[" pero viene cortado a mitad (sin cerrar) → no debe pisar
        // el dataset bueno con uno incompleto.
        $truncado = '[{"codigo":"TST1","rubro":"SILICON CASE","descripcion":"X","precio_usd":1.5,"stock":3,"flag":"Stock"';
        $this->enviar('productos', $truncado)->assertStatus(422);
        $this->assertSame(0, Producto::count());
    }

    public function test_registra_la_frescura_del_sync(): void
    {
        // Antes del push no hay marca de frescura → el aviso "datos viejos" no se puede calcular.
        $this->assertNull(\App\Models\SyncEstado::horasDesdeUltimo());

        $this->enviar('productos', $this->payload())->assertOk();

        // Tras el push, el dataset queda registrado y el indicador es reciente (sin esto el
        // aviso de la home de gestión marcaba horas viejas aunque los datos sí se refrescaban).
        $this->assertDatabaseHas('sync_estados', ['dataset' => 'productos', 'filas' => 1]);
        $this->assertLessThan(1, \App\Models\SyncEstado::horasDesdeUltimo());
    }
}

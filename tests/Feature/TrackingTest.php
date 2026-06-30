<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Support\Tracking;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(): Cliente
    {
        return Cliente::create(['cod_client' => '00001', 'razon_social' => 'CLI', 'cuit' => '20',
            'password' => Hash::make('x'), 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
    }

    public function test_registra_evento_con_cliente(): void
    {
        $this->actingAs($this->cliente());
        Tracking::registrar('agregar', 'P1');

        $this->assertDatabaseHas('eventos', ['tipo' => 'agregar', 'detalle' => 'P1', 'cod_client' => '00001']);
    }

    public function test_busqueda_deduplica_por_sesion_y_min_largo(): void
    {
        $this->actingAs($this->cliente());

        Tracking::busqueda('ca');          // muy corta → no registra
        Tracking::busqueda('cables');      // registra
        Tracking::busqueda('CABLES');      // mismo término (case) → no duplica

        $this->assertSame(1, DB::table('eventos')->where('tipo', 'busqueda')->count());
    }

    public function test_resumen_agrega(): void
    {
        $this->actingAs($this->cliente());
        Tracking::registrar('login');
        Tracking::busqueda('cargadores');
        Tracking::registrar('agregar', 'P1');
        Tracking::registrar('agregar', 'P1');

        $r = Tracking::resumen(Carbon::today()->startOfDay(), Carbon::today()->endOfDay());
        $this->assertSame(1, $r['logins']);
        $this->assertSame('cargadores', $r['busquedas']->first()->detalle);
        $this->assertSame(2, (int) $r['agregados']->first()->veces);
    }
}

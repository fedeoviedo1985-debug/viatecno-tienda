<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

// Vigencia del precio congelado 48 hs: reajuste automático por variación del dólar.
class VigenciaPrecioTest extends TestCase
{
    use RefreshDatabase;

    private function pedido(int $dolar, float $usd = 2.0, int $horas = 49): Pedido
    {
        $cli = Cliente::create(['cod_client' => '00001', 'razon_social' => 'T', 'cuit' => '20304050607',
            'password' => 'x', 'debe_cambiar_clave' => false, 'autorizado_web' => true, 'habilitado' => true]);
        $pesos = (int) round($usd * $dolar);
        $p = Pedido::create(['numero' => Pedido::proximoNumero(), 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'T', 'dolar' => $dolar, 'total' => $pesos, 'unidades' => 1, 'estado' => 'en_espera']);
        $p->lineas()->create(['codigo' => 'A1', 'descripcion' => 'X', 'rubro' => 'R', 'cantidad' => 1, 'cant_marcas' => 1,
            'precio_usd' => $usd, 'precio_pesos' => $pesos, 'subtotal' => $pesos]);
        $p->forceFill(['created_at' => now()->subHours($horas)])->save();

        return $p->fresh('lineas');
    }

    public function test_reajustar_a_dolar_recomputa_pesos_y_total(): void
    {
        $p = $this->pedido(1000);   // USD 2 × 1000 = 2000

        $this->assertTrue($p->reajustarADolar(1500));
        $p->refresh()->load('lineas');

        $this->assertSame(1500, (int) $p->dolar);
        $this->assertSame(3000, (int) $p->lineas->first()->precio_pesos);   // 2 × 1500
        $this->assertSame(3000, (int) $p->total);
        $this->assertTrue($p->reajustado());
    }

    public function test_reajustar_devuelve_false_sin_precio_usd(): void
    {
        $p = $this->pedido(1000);
        $p->lineas->first()->update(['precio_usd' => 0]);   // línea sin USD de referencia

        $this->assertFalse($p->fresh('lineas')->reajustarADolar(1500));
        $this->assertSame(1000, (int) $p->fresh()->dolar);   // no tocó nada
    }

    public function test_comando_reajusta_vencido_con_dolar_movido(): void
    {
        Cache::put('dolar_bna', ['venta' => 1500]);   // +50% vs 1000
        $p = $this->pedido(1000);                      // 49h, impago

        $this->artisan('pedidos:reajustar-dolar')->assertSuccessful();

        $this->assertSame(1500, (int) $p->fresh()->dolar);
        $this->assertTrue($p->fresh()->reajustado());
    }

    public function test_comando_no_reajusta_dentro_del_umbral(): void
    {
        Cache::put('dolar_bna', ['venta' => 1050]);   // +5% < 10%
        $p = $this->pedido(1000);

        $this->artisan('pedidos:reajustar-dolar')->assertSuccessful();

        $this->assertSame(1000, (int) $p->fresh()->dolar);
    }

    public function test_comando_no_reajusta_pedido_pagado(): void
    {
        Cache::put('dolar_bna', ['venta' => 1500]);
        $p = $this->pedido(1000);
        $p->marcarPagado(true, 'dev');

        $this->artisan('pedidos:reajustar-dolar')->assertSuccessful();

        $this->assertSame(1000, (int) $p->fresh()->dolar);
    }

    public function test_comando_no_reajusta_dentro_de_las_48hs(): void
    {
        Cache::put('dolar_bna', ['venta' => 1500]);
        $p = $this->pedido(1000, horas: 10);   // todavía garantizado

        $this->artisan('pedidos:reajustar-dolar')->assertSuccessful();

        $this->assertSame(1000, (int) $p->fresh()->dolar);
    }

    public function test_comando_no_reajusta_con_dolar_no_confiable(): void
    {
        Cache::flush();   // sin cotización en caché → no confiable (caería al fallback)
        $p = $this->pedido(1000);

        $this->artisan('pedidos:reajustar-dolar')->assertSuccessful();

        $this->assertSame(1000, (int) $p->fresh()->dolar);
    }
}

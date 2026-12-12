<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Support\Variante;
use Database\Seeders\ProductoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Sincronía de stock con Tango (decisión Lucas 2026-06-19): Tango manda sobre el
// stock/disponibilidad; la web es maestra solo del precio; lo ausente se barre
// (salvo web_only); cortacircuitos ante export parcial.
class ProductoSeederStockTest extends TestCase
{
    use RefreshDatabase;

    private function prod(string $codigo, string $disponibilidad = 'disponible'): Producto
    {
        $sep = Variante::separar('SILICON CASE A06 NEGRO');
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => 'SILICON CASE A06 NEGRO', 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'grupo' => 'SILICON CASE||X', 'color' => $sep['color'],
            'precio_usd' => 2.0, 'stock' => 5, 'disponibilidad' => $disponibilidad, 'activo' => true,
        ]);
    }

    private function row(string $codigo, float $precio = 2.0, string $flag = 'STOCK'): array
    {
        return ['codigo' => $codigo, 'descripcion' => 'SILICON CASE A06 NEGRO', 'rubro' => 'SILICON CASE',
            'precio_usd' => $precio, 'stock' => 5, 'flag' => $flag];
    }

    private function sync(array $rows): void
    {
        app(ProductoSeeder::class)->sincronizar($rows);
    }

    public function test_tango_manda_sobre_disponibilidad_aunque_estuviera_fijada(): void
    {
        $p = $this->prod('A1', 'sin_stock');
        $p->update(['disp_fijada' => true]);   // antes esto bloqueaba el sync

        $this->sync([$this->row('A1', flag: 'STOCK')]);

        $this->assertSame('disponible', $p->fresh()->disponibilidad);
    }

    public function test_precio_fijado_lo_respeta_la_web(): void
    {
        $p = $this->prod('A1');
        $p->update(['precio_usd' => 99, 'precio_fijado' => true]);

        $this->sync([$this->row('A1', precio: 5, flag: 'STOCK')]);

        $this->assertEquals(99.0, (float) $p->fresh()->precio_usd);
    }

    public function test_barrido_marca_sin_stock_lo_ausente_de_tango(): void
    {
        $a = $this->prod('A1');
        $b = $this->prod('B1');   // no vendrá en el export

        $this->sync([$this->row('A1', flag: 'STOCK')]);

        $this->assertSame('disponible', $a->fresh()->disponibilidad);
        $this->assertSame('sin_stock', $b->fresh()->disponibilidad);   // fantasma
    }

    public function test_web_only_no_se_barre(): void
    {
        $a = $this->prod('A1');
        $w = $this->prod('W1');
        $w->update(['web_only' => true]);   // propio de la web, no está en Tango

        $this->sync([$this->row('A1', flag: 'STOCK')]);

        $this->assertSame('disponible', $w->fresh()->disponibilidad);   // exento del barrido
    }

    public function test_cortacircuitos_no_barre_si_el_export_viene_chico(): void
    {
        foreach (['A1', 'B1', 'C1', 'D1'] as $c) {
            $this->prod($c);
        }

        // Export con 1 de 4 (posible export parcial) → NO debe barrer.
        $this->sync([$this->row('A1', flag: 'STOCK')]);

        $this->assertSame('disponible', Producto::where('codigo', 'B1')->first()->disponibilidad);
        $this->assertSame('disponible', Producto::where('codigo', 'C1')->first()->disponibilidad);
    }

    public function test_funda_nueva_entra_oculta_hasta_tener_foto(): void
    {
        $this->sync([$this->row('FUTESOPG75RS')]);

        $p = Producto::where('codigo', 'FUTESOPG75RS')->first();
        $this->assertSame('fundas', $p->categoria);
        $this->assertFalse((bool) $p->activo);
    }

    public function test_sync_guarda_la_alicuota_de_iva_de_tango(): void
    {
        $this->sync([$this->row('MOUSE1') + ['iva' => 10.5], $this->row('CABLE1') + ['iva' => 21], $this->row('VIEJO1')]);

        $this->assertEquals(10.5, Producto::where('codigo', 'MOUSE1')->value('iva_porcentaje'));
        $this->assertEquals(21, Producto::where('codigo', 'CABLE1')->value('iva_porcentaje'));
        $this->assertEquals(21, Producto::where('codigo', 'VIEJO1')->value('iva_porcentaje'));   // export sin el dato: default
    }

    public function test_reglas_de_ocultos_incluyen_agendas(): void
    {
        $this->assertSame(['fundas', 'vidrios', 'agendas'], ProductoSeeder::NUEVOS_OCULTOS);
    }

    public function test_funda_existente_activa_no_se_oculta_en_el_sync(): void
    {
        $p = $this->prod('A1');

        $this->sync([$this->row('A1')]);

        $this->assertTrue((bool) $p->fresh()->activo);
    }

    public function test_articulo_nuevo_de_otro_rubro_entra_activo(): void
    {
        $this->sync([['codigo' => 'AUJBL1', 'descripcion' => 'AURICULAR BLUETOOTH JBL TUNE 520BT NEGRO',
            'rubro' => 'AUDIO/AURICULARES', 'precio_pesos' => 50000, 'stock' => 3, 'flag' => 'STOCK']]);

        $p = Producto::where('codigo', 'AUJBL1')->first();
        $this->assertNotContains($p->categoria, \Database\Seeders\ProductoSeeder::NUEVOS_OCULTOS);
        $this->assertTrue((bool) $p->activo);
    }
}

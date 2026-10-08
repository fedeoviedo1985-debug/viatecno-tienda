<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Support\FichaGenerica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FichaGenericaTest extends TestCase
{
    use RefreshDatabase;

    private function producto(array $attrs = []): Producto
    {
        return Producto::create(array_merge([
            'codigo'         => 'X' . fake()->unique()->numberBetween(1, 999999),
            'descripcion'    => 'CASE',
            'grupo'          => '',
            'rubro'          => 'accesorios',
            'categoria'      => 'accesorios',
            'precio_usd'     => 0,
            'precio_pesos'   => 1000,
            'stock'          => 5,
            'reservado'      => 0,
            'disponibilidad' => 'disponible',
            'activo'         => true,
        ], $attrs));
    }

    public function test_clasifica_el_vidrio_templado_y_arma_la_compatibilidad(): void
    {
        $f = FichaGenerica::para('VIDRIO TEMPLADO 9D SAM A53 5G NEGRO', 'SMARTPHONES/VIDRIO TEMPLADO/5D/6D');

        $this->assertNotNull($f);
        $this->assertSame('vidrio', $f['familia']);
        $this->assertStringContainsString('Compatibilidad: Samsung A53 5G', $f['specs']);
        $this->assertStringContainsString('Material: vidrio templado', $f['specs']);
        $this->assertStringContainsString('Color: negro', $f['specs']);
    }

    public function test_el_nombre_de_diseno_no_se_cuela_en_la_compatibilidad(): void
    {
        // "PALM CIELO" es el nombre del estampado, no parte del modelo del celular.
        $f = FichaGenerica::para('CASE DISEÑO TECNOCEL MOTO G9+ PALM CIELO', 'SMARTPHONES/FUNDAS/CASE REFORZADOS');

        $this->assertNotNull($f);
        $this->assertStringContainsString('Compatibilidad: Motorola G9+', $f['specs']);
        $this->assertStringNotContainsString('PALM', $f['specs']);
        $this->assertStringNotContainsString('CIELO', $f['specs']);
    }

    public function test_el_color_de_apple_no_se_cuela_en_la_compatibilidad(): void
    {
        $f = FichaGenerica::para('SILICON CASE REPLICA IPH 16 STONE', 'SMARTPHONES/SILICONE COVER/SILICONE REPLICA');

        $this->assertNotNull($f);
        $this->assertStringContainsString('Compatibilidad: iPhone 16', $f['specs']);
        $this->assertStringNotContainsString('STONE', $f['specs']);
        $this->assertStringContainsString('no es producto original', $f['specs']);
    }

    public function test_ignora_las_medidas_y_el_ruido_previo_a_la_marca(): void
    {
        $f = FichaGenerica::para('CASE SILICON LISA 1.8MM SAM S20 FE AMARILLO', 'SMARTPHONES/FUNDAS/SILICONE CASE');

        $this->assertSame('silicona', $f['familia']);
        $this->assertStringContainsString('Compatibilidad: Samsung S20 FE', $f['specs']);
        $this->assertStringNotContainsString('1.8MM', $f['specs']);
    }

    public function test_la_marca_repetida_no_rompe_el_modelo(): void
    {
        $f = FichaGenerica::para('SILICONE CASE REPLICA IPHONE IPH 6 PLUS GRIS', 'SMARTPHONES/SILICONE COVER');

        $this->assertStringContainsString('Compatibilidad: iPhone 6 Plus', $f['specs']);
    }

    public function test_sin_marca_reconocida_no_inventa_compatibilidad(): void
    {
        $f = FichaGenerica::para('CASE SOFT REFORZADA LISA SJ7 PRIME NEGRO', 'SMARTPHONES/FUNDAS/CASE SOFT');

        $this->assertNotNull($f);
        $this->assertStringNotContainsString('Compatibilidad:', $f['specs']);
    }

    public function test_devuelve_null_cuando_no_puede_clasificar_la_familia(): void
    {
        $this->assertNull(FichaGenerica::para('AURICULARES JBL TUNE 520C NEGRO', 'AUDIO/AURICULARES'));
        $this->assertNull(FichaGenerica::para('', ''));
    }

    public function test_distingue_cobertura_total_de_pantalla_plana(): void
    {
        $full  = FichaGenerica::para('VIDRIO TEMPLADO 9D SAM A21S NEGRO', '');
        $plano = FichaGenerica::para('VIDRIO TEMPLADO SAM A21S', '');

        $this->assertStringContainsString('pantalla completa', $full['specs']);
        $this->assertStringContainsString('superficie plana', $plano['specs']);
    }

    public function test_el_comando_no_escribe_nada_sin_aplicar(): void
    {
        $p = $this->producto([
            'descripcion' => 'VIDRIO TEMPLADO 9D SAM A53 5G NEGRO',
            'grupo'       => 'SMARTPHONES/VIDRIOS||VIDRIO 9D SAM A53',
        ]);

        $this->artisan('fichas:generar --muestra=0')->assertSuccessful();

        $this->assertNull($p->fresh()->descripcion_tecnica);
    }

    public function test_el_comando_aplica_la_ficha_a_todo_el_grupo(): void
    {
        $grupo = 'SMARTPHONES/VIDRIOS||VIDRIO 9D SAM A53';
        $a = $this->producto(['descripcion' => 'VIDRIO 9D SAM A53 NEGRO', 'grupo' => $grupo]);
        $b = $this->producto(['descripcion' => 'VIDRIO 9D SAM A53 BLANCO', 'grupo' => $grupo]);

        $this->artisan('fichas:generar --aplicar --muestra=0')->assertSuccessful();

        foreach ([$a, $b] as $p) {
            $this->assertStringContainsString('vidrio templado', $p->fresh()->descripcion_tecnica);
            $this->assertSame('generada-desde-catalogo', $p->fresh()->spec_fuente);
        }
    }

    public function test_no_pisa_una_ficha_hecha_a_mano(): void
    {
        $p = $this->producto([
            'descripcion'         => 'VIDRIO 9D SAM A53 NEGRO',
            'grupo'               => 'SMARTPHONES/VIDRIOS||VIDRIO 9D SAM A53',
            'descripcion_tecnica' => '• Ficha escrita por Federico',
            'specs_manual'        => true,
        ]);

        $this->artisan('fichas:generar --aplicar --muestra=0')->assertSuccessful();

        $this->assertSame('• Ficha escrita por Federico', $p->fresh()->descripcion_tecnica);
    }

    public function test_no_pisa_una_ficha_investigada(): void
    {
        $p = $this->producto([
            'descripcion'         => 'VIDRIO 9D SAM A53 NEGRO',
            'grupo'               => 'SMARTPHONES/VIDRIOS||VIDRIO 9D SAM A53',
            'descripcion_tecnica' => '• Ficha de la investigacion web',
            'spec_fuente'         => 'https://ejemplo.com',
        ]);

        $this->artisan('fichas:generar --aplicar --muestra=0')->assertSuccessful();

        $this->assertSame('• Ficha de la investigacion web', $p->fresh()->descripcion_tecnica);
    }
    /** @dataProvider modelosAbreviados */
    public function test_reconoce_modelos_abreviados_del_maestro(string $desc, string $compat): void
    {
        $f = FichaGenerica::para($desc, '');

        $this->assertNotNull($f);
        $this->assertStringContainsString('Compatibilidad: ' . $compat . "\n", $f['specs'] . "\n");
    }

    public static function modelosAbreviados(): array
    {
        return [
            'air no se pierde'     => ['VIDRIO TEMPLADO 18D IP 17 AIR NEGRO', 'iPhone 17 Air'],
            'galaxy s sin marca'   => ['VIDRIO 9D S25 PLUS', 'Samsung S25 Plus'],
            'edge abreviado'       => ['VIDRIO 9D SA S25 EDG', 'Samsung S25 Edge'],
            'sufijo pegado iphone' => ['VIDRIO TEMPLADO 18D I16PLUS NEGRO', 'iPhone 16 Plus'],
            'sufijo pegado poco'   => ['VIDRIO TEMPLADO 9D POCO M7PRO NEGRO', 'Poco M7 Pro'],
            'fe pegado'            => ['VIDRIO 9D SAMS S23FE', 'Samsung S23 FE'],
        ];
    }

    public function test_ip_en_un_articulo_de_tablet_no_se_toma_como_iphone(): void
    {
        $f = FichaGenerica::para('VIDRIO TEMPLADO TABLET IP AIR 3', '');

        $this->assertNotNull($f);
        $this->assertStringNotContainsString('iPhone', $f['specs']);
        $this->assertStringNotContainsString('Compatibilidad', $f['specs']);
    }

    public function test_la_agenda_de_tablet_no_promete_ranuras_para_tarjetas(): void
    {
        $f = FichaGenerica::para('FUNDA PARA TABLET IPAD 11 A16', 'SMARTPHONES/AGENDA||FUNDA PARA TABLET IPAD 11 A16');

        $this->assertSame('agenda', $f['familia']);
        $this->assertStringContainsString('Compatibilidad: iPad 11 A16', $f['specs']);
        $this->assertStringNotContainsString('tarjetas', $f['specs']);
    }
}

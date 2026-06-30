<?php

namespace Tests\Unit;

use App\Support\Variante;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VarianteTest extends TestCase
{
    /** Colores escritos completos: se separan y dejan la base limpia. */
    public function test_separa_colores_completos(): void
    {
        $this->assertSame(
            ['base' => 'SILICON CASE IPH 11', 'color' => 'NEGRO'],
            Variante::separar('SILICON CASE IPH 11 NEGRO')
        );
    }

    /**
     * Regresión del bug de los "bumpers" (2026-06-11): los colores TRUNCADOS
     * en los datos (VER=verde, ROS CLA=rosa claro, PLAT, AZ, NE…) deben caer en
     * la MISMA base que sus hermanos escritos completos, no armar grupo aparte.
     *
     */
    #[DataProvider('truncados')]
    public function test_separa_colores_truncados(string $desc, string $base, string $color): void
    {
        $sep = Variante::separar($desc);
        $this->assertSame($base, $sep['base'], "base de «{$desc}»");
        $this->assertSame($color, $sep['color'], "color de «{$desc}»");
    }

    public static function truncados(): array
    {
        return [
            'verde truncado'      => ['BUMPER TABLET 10 A 11 VER', 'BUMPER TABLET 10 A 11', 'VER'],
            'rosa claro truncado' => ['BUMPER TABLET 10 A 11 ROS CLA', 'BUMPER TABLET 10 A 11', 'ROS CLA'],
            'plateado truncado'   => ['CASE LM2 MT EDGE 50 PRO PLAT', 'CASE LM2 MT EDGE 50 PRO', 'PLAT'],
            'azul 2 letras'       => ['COV REF COL IPH 16 PRO MAX AZ', 'COV REF COL IPH 16 PRO MAX', 'AZ'],
            // El parser normaliza "/" a espacio (para colores compuestos tipo ROSA/DORADO).
            'negro 2 letras'      => ['CABLE MICROUSB 2A/FAST 1M NE', 'CABLE MICROUSB 2A FAST 1M', 'NE'],
        ];
    }

    /**
     * "NEO" NO es color (neón) sino MODELO (Samsung J7 Neo, Moto Edge 30/40 Neo).
     * Nunca debe consumirse como color: la base conserva el modelo entero.
     */
    public function test_neo_es_modelo_no_color(): void
    {
        $sep = Variante::separar('VIDRIO 9D MOTO EDGE 30 NEO');
        $this->assertSame('VIDRIO 9D MOTO EDGE 30 NEO', $sep['base']);
        $this->assertNull($sep['color']);
    }

    /**
     * Artículos BICOLOR (un solo producto de dos colores): el color es el par y la
     * base queda igual que sus hermanos de un color → agrupan juntos.
     */
    #[DataProvider('bicolor')]
    public function test_separa_bicolor(string $desc, string $base, string $color): void
    {
        $sep = Variante::separar($desc);
        $this->assertSame($base, $sep['base'], "base de «{$desc}»");
        $this->assertSame($color, $sep['color'], "color de «{$desc}»");
    }

    public static function bicolor(): array
    {
        return [
            'slash dos colores'   => ['CORREA LISA NEGRO/BLANCO', 'CORREA LISA', 'NEGRO BLANCO'],
            'slash truncados'     => ['CORREA TRENZADA NARAN/AZUL', 'CORREA TRENZADA', 'NARAN AZUL'],
            'guion dos colores'   => ['M LIBRES ECO M3 BLANCO-VERDE', 'M LIBRES ECO M3', 'BLANCO VERDE'],
            'femenino NEGRA'      => ['CORREA TRENZADA NEGRA', 'CORREA TRENZADA', 'NEGRA'],
        ];
    }

    /** Un guion dentro de un CÓDIGO DE MODELO (SY-T8) NO se parte como bicolor. */
    public function test_guion_de_modelo_no_se_parte(): void
    {
        $sep = Variante::separar('AURICULAR SY-T8 NEGRO');
        $this->assertSame('AURICULAR SY-T8', $sep['base']);
        $this->assertSame('NEGRO', $sep['color']);
    }

    /**
     * "Azul Eléctrico" (azul estándar) viene como AZUL + E/EL/ELEC/ELECT: es UN color
     * y debe agrupar con el resto de colores del modelo (no quedar suelto).
     */
    #[DataProvider('azulElectrico')]
    public function test_azul_electrico_es_un_color(string $desc, string $base, string $color): void
    {
        $sep = Variante::separar($desc);
        $this->assertSame($base, $sep['base'], "base de «{$desc}»");
        $this->assertSame($color, $sep['color'], "color de «{$desc}»");
        $this->assertStringNotContainsString('linear-gradient', Variante::swatchCss($color), 'azul eléctrico es sólido');
    }

    public static function azulElectrico(): array
    {
        return [
            'E suelta'   => ['SILICON CASE A26 AZUL E', 'SILICON CASE A26', 'AZUL E'],
            'ELEC'       => ['SILICON CASE A22 5G AZUL ELEC', 'SILICON CASE A22 5G', 'AZUL ELEC'],
            'EL'         => ['SILICON CASE XIAOMI A3 AZUL EL', 'SILICON CASE XIAOMI A3', 'AZUL EL'],
            'ELECTRICO'  => ['SILICON CASE S25 AZUL ELECTRICO', 'SILICON CASE S25', 'AZUL ELECTRICO'],
        ];
    }

    public function test_azul_electrico_label(): void
    {
        $this->assertSame('Azul Eléctrico', Variante::colorLabel('AZUL E'));
        $this->assertSame('Azul Eléctrico', Variante::colorLabel('AZUL ELEC'));
    }

    /**
     * Guard: un modificador SUELTO (sin color real antes) NO es color. Un modelo que
     * termina en "E" (tipo "MOTO E") conserva la base; la "E" no se consume como color.
     */
    public function test_modificador_suelto_no_es_color(): void
    {
        $sep = Variante::separar('SILICON CASE MOTO E');
        $this->assertSame('SILICON CASE MOTO E', $sep['base']);
        $this->assertNull($sep['color']);

        // Y un modelo con número (E14) tampoco se rompe: el color es el de verdad.
        $sep2 = Variante::separar('SILICON CASE MOTO E14 NEGRO');
        $this->assertSame('SILICON CASE MOTO E14', $sep2['base']);
        $this->assertSame('NEGRO', $sep2['color']);
    }

    /** "CORAZON" es una FORMA, no un color (no confundir con CORAL). */
    public function test_corazon_no_es_color(): void
    {
        $sep = Variante::separar('ANILLO AD CORAZON NEGRO');
        $this->assertSame('ANILLO AD CORAZON', $sep['base']);
        $this->assertSame('NEGRO', $sep['color']);
    }

    /** El swatch es sólido para un color y un degradé partido a la mitad para bicolor. */
    public function test_swatch_solido_y_bicolor(): void
    {
        $this->assertSame('#1f2937', Variante::swatchCss('NEGRO'));
        $this->assertStringContainsString('linear-gradient', Variante::swatchCss('NEGRO BLANCO'));
        $this->assertSame('#9ca3af', Variante::swatchCss(null));
    }

    /**
     * "Rosa Dorado" (rosegold) es UN color, no bicolor: swatch SÓLIDO y label lindo.
     * Pero "Rosa/Fucsia" SÍ es bicolor real (correas) → degradé.
     */
    public function test_rosa_dorado_es_un_solo_color(): void
    {
        // TODAS las grafías de rosegold de los datos de Tango → "Rosa Dorado" sólido
        // (auditoría 2026-06-24: el caso "case liso M2" mostraba 3 nombres distintos).
        foreach (['ROS DOR', 'ROSA DORADO', 'ROS/DOR', 'ROSADORADO', 'ROSADORA', 'ROSADORADA', 'ROSA DORADA'] as $c) {
            $col = str_replace('/', ' ', $c);
            $this->assertSame('#e8b4b8', Variante::swatchCss($col), "swatch de «{$c}»");
            $this->assertStringNotContainsString('linear-gradient', Variante::swatchCss($col), "«{$c}» no debe ser bicolor");
            $this->assertSame('Rosa Dorado', Variante::colorLabel($col), "label de «{$c}»");
        }
        // El caso real: "CASE LM2 SMG A04 ROSADORA" separa modelo y color rosegold.
        $sep = Variante::separar('CASE LM2 SMG A04 ROSADORA');
        $this->assertSame('CASE LM2 SMG A04', $sep['base']);
        $this->assertSame('Rosa Dorado', Variante::colorLabel($sep['color']));

        // NO contaminar los colores vecinos: dorado solo = "Dorado", rosa sola = "Rosa".
        $this->assertSame('Dorado', Variante::colorLabel('DORADO'));
        $this->assertSame('Rosa', Variante::colorLabel('ROSA'));
        $this->assertSame('Rosa Claro', Variante::colorLabel('ROS CLA'));
        // Bicolor real: sigue partido.
        $this->assertStringContainsString('linear-gradient', Variante::swatchCss('ROSA FUCSIA'));
    }

    /** Las etiquetas de color expanden truncados para el cliente. */
    public function test_label_de_color_legible(): void
    {
        $this->assertSame('Verde', Variante::colorLabel('VER'));
        $this->assertSame('Negro', Variante::colorLabel('NEGRA'));
        $this->assertSame('Naranja Azul', Variante::colorLabel('NARAN AZUL'));
        $this->assertSame('Único', Variante::colorLabel(null));
    }
}

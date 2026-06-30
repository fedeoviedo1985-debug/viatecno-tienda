<?php

namespace Tests\Unit;

use App\Support\Atributos;
use App\Support\Variante;
use PHPUnit\Framework\TestCase;

class UnificacionColorTest extends TestCase
{
    /** En AGENDA ECO 5, verde y turquesa se unifican en "Verde Agua" (un solo color). */
    public function test_agenda_eco5_unifica_verde_y_turquesa(): void
    {
        $this->assertSame('VERDEAGUA', Atributos::derivar('AGENDA ECO 5', 'ECO 5 MT G13 VERDE')['color']);
        $this->assertSame('VERDEAGUA', Atributos::derivar('AGENDA ECO 5', 'ECO 5 SM A22 4G TURQUESA')['color']);
        $this->assertSame('Verde Agua', Variante::colorLabel('VERDEAGUA'));
        $this->assertSame('#2dd4bf', Variante::swatchCss('VERDEAGUA'));   // swatch aqua, no verde puro
    }

    /** En BUMPERS, "Rosa" (ROS) y "Rosa Claro" (ROS CLA) son el mismo → "Rosa Claro". */
    public function test_bumpers_unifica_rosa_en_rosa_claro(): void
    {
        $this->assertSame('ROS CLA', Atributos::derivar('BUMPERS', 'BUMPER TABLET 7 A 9 ROS')['color']);
        $this->assertSame('ROS CLA', Atributos::derivar('BUMPERS', 'BUMPER TABLET 10 A 11 ROS CLA')['color']);
        $this->assertSame('Rosa Claro', Variante::colorLabel('ROS CLA'));
    }

    /** La unificación es SOLO de ese rubro: el resto del catálogo no se toca. */
    public function test_no_afecta_otros_rubros(): void
    {
        $this->assertSame('VERDE', Atributos::derivar('SILICON CASE', 'SILICON CASE IPH 11 VERDE')['color']);
        $this->assertSame('TURQUESA', Atributos::derivar('AGENDA UNIVERSAL ECO', 'AG. UNIV ECO TURQUESA')['color']);
        // El "Rosa" de otros rubros NO se toca (sigue "Rosa", no "Rosa Claro").
        $this->assertSame('ROS', Atributos::derivar('SILICON CASE', 'SILICON CASE IPH 11 ROS')['color']);
    }
}

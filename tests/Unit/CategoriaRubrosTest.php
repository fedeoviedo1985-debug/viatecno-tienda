<?php

namespace Tests\Unit;

use App\Support\Categoria;
use PHPUnit\Framework\TestCase;

// Clasificación de rubros de Tango que caían mal (05/12/2026).
class CategoriaRubrosTest extends TestCase
{
    public function test_borde_diamantes_son_fundas(): void
    {
        $this->assertSame('fundas', Categoria::de('SMARTPHONES/BORDE DIAMANTES'));
    }

    public function test_tablets_generico_y_varios_son_fundas(): void
    {
        $this->assertSame('fundas', Categoria::de('TABLETS'));
        $this->assertSame('fundas', Categoria::de('tablets/varios '));
    }

    public function test_tablets_reales_siguen_en_computacion(): void
    {
        $this->assertSame('computacion', Categoria::de('TABLET'));
        $this->assertSame('computacion', Categoria::de('TABLETS/SAMSUNG'));
    }

    public function test_subrubros_de_tablet_ya_correctos_no_cambian(): void
    {
        $this->assertSame('fundas', Categoria::de('TABLETS/FUNDAS'));
        $this->assertSame('vidrios', Categoria::de('TABLETS/VIDRIOS TEMPLADOS TABLET'));
        $this->assertSame('agendas_tablet', Categoria::de('TABLETS/SIGNO/AGENDA'));
        $this->assertSame('cargadores', Categoria::de('CARGADORES/FUENTES/CELULARES/TABLETS'));
    }
}

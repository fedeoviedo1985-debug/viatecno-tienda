<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaLinea;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComprobanteTest extends TestCase
{
    use RefreshDatabase;

    private function vendedor(string $cod): User
    {
        static $n = 0; $n++;
        return User::create([
            'name' => "V{$n}", 'email' => "v{$n}@tecnocel.com.ar",
            'rol' => 'vendedor', 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x'),
        ]);
    }

    private function venta(string $empresa, string $codVended, string $nComp): Venta
    {
        return Venta::create([
            'empresa' => $empresa, 'cod_client' => '00001', 'cod_vended' => $codVended,
            'fecha_emis' => Carbon::today()->toDateString(), 't_comp' => 'FAC', 'n_comp' => $nComp,
            'importe' => 50000, 'importe_iva' => 8677, 'importe_neto' => 41323, 'signo' => 1,
        ]);
    }

    public function test_remito_tecnocel_se_genera(): void
    {
        Cliente::create(['cod_client' => '00001', 'razon_social' => 'CLIENTE UNO', 'localidad' => 'MDP',
            'cuit' => '20111', 'cod_vended' => '02', 'password' => Hash::make('x'), 'autorizado_web' => true, 'habilitado' => true]);
        $v = $this->venta('tecnocel', '02', 'X-0001');
        VentaLinea::create(['empresa' => 'tecnocel', 't_comp' => 'FAC', 'n_comp' => 'X-0001',
            'cod_articu' => 'A1', 'descripcion' => 'CABLE USB', 'cantidad' => 2, 'precio' => 1000, 'importe' => 2000]);

        $this->actingAs($this->vendedor('02'), 'staff')
            ->get(route('gestion.comprobante.pdf', $v))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_vendedor_no_descarga_comprobante_ajeno(): void
    {
        $v = $this->venta('tecnocel', '10', 'X-0002');   // del vendedor 10

        $this->actingAs($this->vendedor('02'), 'staff')
            ->get(route('gestion.comprobante.pdf', $v))
            ->assertForbidden();
    }

    public function test_factura_marcas_sin_pdf_se_reconstruye(): void
    {
        // Sin PDF cacheado → se reconstruye el duplicado desde los renglones + CAE.
        $v = $this->venta('marcas', '02', 'A0000500009999');
        $v->update(['cae' => '75123456789012', 'pto_vta' => '00005']);
        VentaLinea::create(['empresa' => 'marcas', 't_comp' => 'FAC', 'n_comp' => 'A0000500009999',
            'cod_articu' => 'V1', 'descripcion' => 'VIDRIO 9D', 'cantidad' => 5, 'precio' => 1000, 'importe' => 5000]);

        $this->actingAs($this->vendedor('02'), 'staff')
            ->get(route('gestion.comprobante.pdf', $v))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_factura_marcas_con_pdf_se_sirve(): void
    {
        $v = $this->venta('marcas', '02', 'CON-PDF-0001');
        $ruta = $v->rutaPdfMarcas();
        @mkdir(dirname($ruta), 0777, true);
        file_put_contents($ruta, "%PDF-1.4 test");

        try {
            $this->actingAs($this->vendedor('02'), 'staff')
                ->get(route('gestion.comprobante.pdf', $v))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        } finally {
            @unlink($ruta);
        }
    }
}

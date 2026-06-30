<?php

namespace Tests\Feature;

use App\Livewire\VistaCuentaCorriente;
use App\Models\CcMovimiento;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use App\Support\CuentaCorriente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CuentaCorrienteTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod, string $codVended): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => "CLI {$cod}", 'cuit' => '20'.$cod,
            'cod_vended' => $codVended, 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
    }

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "s{$n}@t.com", 'rol' => $rol, 'cod_vended' => $cod, 'activo' => true, 'password' => Hash::make('x')]);
    }

    private function mov(string $cod, string $codVended, string $tComp, float $importe, string $n, string $estado = 'CAN'): void
    {
        CcMovimiento::create(['empresa' => 'marcas', 'moneda' => 'ARS', 'cod_client' => $cod, 'cod_vended' => $codVended,
            'fecha_emis' => '2026-01-0'.$n, 't_comp' => $tComp, 'n_comp' => "C{$cod}{$n}", 'estado' => $estado,
            'importe' => $importe, 'signo' => in_array($tComp, ['REC', 'N/C']) ? -1 : 1]);
    }

    /** Movimiento en una cuenta en dólares (1xxxx): el saldo se lleva en importe_usd. */
    private function movUsd(string $cod, string $codVended, string $tComp, float $usd, string $n, string $estado = 'CAN'): void
    {
        $cotiz = 1000.0;
        CcMovimiento::create(['empresa' => 'marcas', 'moneda' => 'USD', 'cod_client' => $cod, 'cod_vended' => $codVended,
            'fecha_emis' => '2026-01-0'.$n, 't_comp' => $tComp, 'n_comp' => "C{$cod}{$n}", 'estado' => $estado,
            'importe' => $usd * $cotiz, 'cotiz' => $cotiz, 'importe_usd' => $usd,
            'signo' => in_array($tComp, ['REC', 'N/C']) ? -1 : 1]);
    }

    public function test_debe_haber_y_saldo(): void
    {
        $this->mov('00001', '02', 'FAC', 10000, '1');   // debe → saldo 10000
        $this->mov('00001', '02', 'REC', 4000, '2');    // haber → saldo 6000
        $this->mov('00001', '02', 'FAC', 1000, '3');    // debe → saldo 7000

        $cc = CuentaCorriente::de('00001', 'marcas');
        $this->assertEqualsWithDelta(10000, $cc[0]->debe, 0.5);
        $this->assertEqualsWithDelta(4000, $cc[1]->haber, 0.5);
        $this->assertEqualsWithDelta(7000, $cc->last()->saldo, 0.5);
        $this->assertEqualsWithDelta(7000, CuentaCorriente::saldo('00001'), 0.5);
    }

    public function test_cliente_ve_su_cuenta(): void
    {
        $cli = $this->cliente('00001', '02');
        $this->mov('00001', '02', 'FAC', 5000, '1');

        Livewire::actingAs($cli);
        Livewire::test(VistaCuentaCorriente::class)
            ->assertSee('C000011')   // su comprobante
            ->assertSee('5.000');
    }

    public function test_contado_no_genera_saldo(): void
    {
        // Una venta de CONTADO (ESTADO '***') se paga en el acto: NO es deuda.
        $this->mov('00001', '02', 'FAC', 50000, '1', '***');   // contado → no cuenta
        $this->mov('00001', '02', 'FAC', 8000, '2', 'PEN');    // cuenta corriente pendiente
        $this->mov('00001', '02', 'REC', 3000, '3', 'IMP');    // pago parcial

        // Saldo = 8000 - 3000 = 5000 (el contado de 50000 NO suma).
        $this->assertEqualsWithDelta(5000, CuentaCorriente::saldo('00001'), 0.5);

        // El extracto tampoco incluye el comprobante contado.
        $cc = CuentaCorriente::de('00001', 'marcas');
        $this->assertCount(2, $cc);
        $this->assertEqualsWithDelta(5000, $cc->last()->saldo, 0.5);
    }

    public function test_acreedores_lista_saldos_a_favor(): void
    {
        $this->cliente('00030', '02');
        $this->cliente('00040', '02');
        $this->mov('00030', '02', 'FAC', 2000, '1');   // debe 2000 (deudor)
        $this->mov('00040', '02', 'REC', 5000, '1');   // pagó de más → 5000 a favor

        $deu = CuentaCorriente::deudores('02');
        $this->assertTrue($deu->contains('cod_client', '00030'));
        $this->assertFalse($deu->contains('cod_client', '00040'));

        $acr = CuentaCorriente::acreedores('02');
        $this->assertCount(1, $acr);
        $this->assertSame('00040', $acr->first()->cod_client);
        $this->assertEqualsWithDelta(5000, $acr->first()->saldo, 0.5);   // magnitud positiva
    }

    public function test_cuenta_en_dolares_saldo_en_usd(): void
    {
        // Cliente 1xxxx = opera SOLO en dólares; el saldo se lleva en USD.
        $this->cliente('10500', '02');
        $this->movUsd('10500', '02', 'FAC', 1000, '1');   // debe US$ 1000
        $this->movUsd('10500', '02', 'REC', 300, '2');    // haber US$ 300

        $this->assertSame('USD', CuentaCorriente::moneda('10500'));
        $this->assertEqualsWithDelta(700, CuentaCorriente::saldo('10500'), 0.01);   // en USD, no en pesos

        // Aparece en deudores USD, NO en deudores pesos.
        $this->assertTrue(CuentaCorriente::deudores('02', 'USD')->contains('cod_client', '10500'));
        $this->assertFalse(CuentaCorriente::deudores('02', 'ARS')->contains('cod_client', '10500'));
    }

    public function test_pesos_y_dolares_no_se_mezclan(): void
    {
        $this->cliente('00060', '02');   // peso
        $this->cliente('10060', '02');   // dólar
        $this->mov('00060', '02', 'FAC', 5000, '1');        // debe $5000 (pesos)
        $this->movUsd('10060', '02', 'FAC', 80, '1');       // debe US$80 (dólares)

        // Cada lista tiene solo su moneda.
        $ars = CuentaCorriente::deudores('02', 'ARS');
        $usd = CuentaCorriente::deudores('02', 'USD');
        $this->assertTrue($ars->contains('cod_client', '00060'));
        $this->assertFalse($ars->contains('cod_client', '10060'));
        $this->assertTrue($usd->contains('cod_client', '10060'));
        $this->assertFalse($usd->contains('cod_client', '00060'));
        // El saldo de la cuenta dólar no se cuenta como pesos.
        $this->assertEqualsWithDelta(80, $usd->firstWhere('cod_client', '10060')->saldo, 0.01);
    }

    public function test_deudores_scoped_por_vendedor(): void
    {
        $this->cliente('00010', '02');
        $this->cliente('00020', '10');
        $this->mov('00010', '02', 'FAC', 8000, '1');   // del vendedor 02, debe 8000
        $this->mov('00020', '10', 'FAC', 5000, '1');   // del vendedor 10

        $deu = CuentaCorriente::deudores('02');
        $this->assertCount(1, $deu);
        $this->assertSame('00010', $deu->first()->cod_client);
    }

    public function test_carrito_muestra_saldo_pendiente(): void
    {
        $cli = $this->cliente('00001', '02');
        $this->mov('00001', '02', 'FAC', 12345, '1');
        \App\Models\Producto::create(['codigo' => 'P1', 'descripcion' => 'ART', 'rubro' => 'CABLES', 'categoria' => 'cables',
            'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '', 'precio_usd' => 1, 'stock' => 5,
            'disponibilidad' => 'disponible', 'activo' => true]);
        \App\Support\Carrito::agregar('P1');

        Livewire::actingAs($cli);
        Livewire::test(\App\Livewire\CarritoPedido::class)->assertSee('saldo pendiente');
    }

    private function movFecha(string $cod, string $tComp, string $n, string $fecha): CcMovimiento
    {
        return CcMovimiento::create(['empresa' => 'marcas', 'moneda' => 'ARS', 'cod_client' => $cod, 'cod_vended' => '02',
            'fecha_emis' => $fecha, 't_comp' => $tComp, 'n_comp' => $n, 'estado' => 'PEN',
            'importe' => 1000, 'signo' => in_array($tComp, ['REC', 'N/C']) ? -1 : 1]);
    }

    public function test_movimientos_en_orden_descendente(): void
    {
        $cli = $this->cliente('00001', '02');
        $this->movFecha('00001', 'FAC', 'N1', '2026-01-01');
        $this->movFecha('00001', 'FAC', 'N2', '2026-03-15');   // el más reciente
        $this->movFecha('00001', 'FAC', 'N3', '2026-02-10');

        Livewire::actingAs($cli);
        $movs = Livewire::test(VistaCuentaCorriente::class)->viewData('movs');

        $this->assertSame('N2', $movs->first()->n_comp);   // lo más reciente arriba
        $this->assertSame('N1', $movs->last()->n_comp);
    }

    public function test_pagina_de_a_30(): void
    {
        $cli = $this->cliente('00002', '02');
        for ($i = 0; $i < 35; $i++) {
            $this->movFecha('00002', 'FAC', 'M' . $i, Carbon::parse('2026-01-01')->addDays($i)->toDateString());
        }

        Livewire::actingAs($cli);
        $movs = Livewire::test(VistaCuentaCorriente::class)->viewData('movs');

        $this->assertSame(30, $movs->count());   // 30 por página
        $this->assertSame(35, $movs->total());   // 35 en total
    }

    public function test_descarga_comprobante_cuando_hay_venta(): void
    {
        $cli = $this->cliente('00003', '02');
        $this->movFecha('00003', 'FAC', 'F100', '2026-01-05');
        $venta = Venta::create(['empresa' => 'marcas', 'cod_client' => '00003', 'cod_vended' => '02',
            'fecha_emis' => '2026-01-05', 't_comp' => 'FAC', 'n_comp' => 'F100',
            'importe' => 1000, 'importe_iva' => 0, 'importe_neto' => 1000, 'signo' => 1]);

        Livewire::actingAs($cli);
        $vista = Livewire::test(VistaCuentaCorriente::class);

        // El movimiento queda enlazado a su venta y aparece el link de descarga.
        $this->assertSame($venta->id, $vista->viewData('movs')->first()->venta_id);
        $vista->assertSee(route('comprobante.cliente', $venta->id), false);
    }

    public function test_sin_venta_no_hay_descarga(): void
    {
        $cli = $this->cliente('00004', '02');
        $this->movFecha('00004', 'REC', 'R1', '2026-01-05');   // recibo: no tiene Venta

        Livewire::actingAs($cli);
        $movs = Livewire::test(VistaCuentaCorriente::class)->viewData('movs');

        $this->assertNull($movs->first()->venta_id);
    }

    public function test_vendedor_ve_la_de_su_cliente_y_no_la_ajena(): void
    {
        $this->cliente('00010', '02');
        $this->cliente('00020', '10');

        // Vendedor 02 puede ver la del cliente 00010.
        Livewire::actingAs($this->staff('vendedor', '02'), 'staff');
        Livewire::test(VistaCuentaCorriente::class, ['cod' => '00010'])->assertOk();

        // Pero no la del cliente del vendedor 10.
        Livewire::test(VistaCuentaCorriente::class, ['cod' => '00020'])->assertForbidden();
    }
}

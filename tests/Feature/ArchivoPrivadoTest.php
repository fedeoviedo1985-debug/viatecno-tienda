<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Rma;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Las fotos de evidencia de RMA son privadas: solo el cliente dueño o el staff con
// alcance las ven. No deben ser accesibles por URL directa sin autorización.
class ArchivoPrivadoTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(string $cod, string $codVended = '02'): Cliente
    {
        return Cliente::create(['cod_client' => $cod, 'razon_social' => "CLI {$cod}", 'cuit' => '20' . $cod,
            'cod_vended' => $codVended, 'password' => Hash::make('x'), 'debe_cambiar_clave' => false,
            'autorizado_web' => true, 'habilitado' => true]);
    }

    private function staff(string $rol, ?string $cod = null): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "s{$n}@t.com", 'rol' => $rol, 'cod_vended' => $cod,
            'activo' => true, 'debe_cambiar_clave' => false, 'password' => Hash::make('x')]);
    }

    private function rmaConFoto(): Rma
    {
        Storage::fake('local');
        Storage::disk('local')->put('rmas/r-00001-0.webp', 'fake-bytes');
        $cli = $this->cliente('00001', '02');
        return Rma::create(['numero' => 'R-00001', 'cliente_id' => $cli->id, 'cod_client' => '00001',
            'razon_social' => 'CLI', 'cod_vended' => '02', 'estado' => 'solicitada',
            'fotos' => ['rmas/r-00001-0.webp']]);
    }

    public function test_dueno_ve_su_foto(): void
    {
        $rma = $this->rmaConFoto();
        $this->actingAs($rma->cliente, 'web')
            ->get(route('archivo.rma-foto', ['rma' => $rma->id, 'i' => 0]))
            ->assertOk();
    }

    public function test_cliente_ajeno_no_ve_la_foto(): void
    {
        $rma = $this->rmaConFoto();
        $otro = $this->cliente('00002', '02');
        $this->actingAs($otro, 'web')
            ->get(route('archivo.rma-foto', ['rma' => $rma->id, 'i' => 0]))
            ->assertForbidden();
    }

    public function test_sin_login_no_ve_la_foto(): void
    {
        $rma = $this->rmaConFoto();
        $this->get(route('archivo.rma-foto', ['rma' => $rma->id, 'i' => 0]))
            ->assertForbidden();
    }

    public function test_staff_de_la_cartera_ve_la_foto(): void
    {
        $rma = $this->rmaConFoto();
        $this->actingAs($this->staff('vendedor', '02'), 'staff')
            ->get(route('archivo.rma-foto', ['rma' => $rma->id, 'i' => 0]))
            ->assertOk();
    }

    public function test_staff_de_otra_cartera_no_ve_la_foto(): void
    {
        $rma = $this->rmaConFoto();
        $this->actingAs($this->staff('vendedor', '99'), 'staff')
            ->get(route('archivo.rma-foto', ['rma' => $rma->id, 'i' => 0]))
            ->assertForbidden();
    }
}

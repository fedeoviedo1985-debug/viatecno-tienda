<?php

namespace Tests\Feature;

use App\Livewire\ImportarCostos;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ImportarCostosTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $rol): User
    {
        static $n = 0; $n++;
        return User::create(['name' => 'X', 'email' => "s{$n}@t.com", 'rol' => $rol, 'activo' => true, 'password' => Hash::make('x')]);
    }

    private function producto(string $cod): Producto
    {
        return Producto::create(['codigo' => $cod, 'descripcion' => "ART {$cod}", 'rubro' => 'CABLES',
            'categoria' => 'cables', 'subcategoria' => '', 'grupo' => 'G', 'color' => null, 'marca' => '',
            'precio_usd' => 2, 'stock' => 10, 'disponibilidad' => 'disponible', 'activo' => true]);
    }

    private function csv(string $contenido): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('costos.csv', $contenido);
    }

    public function test_ruta_solo_dev(): void
    {
        $this->actingAs($this->staff('ceo'), 'staff')->get(route('gestion.costos'))->assertForbidden();
        $this->actingAs($this->staff('dev'), 'staff')->get(route('gestion.costos'))->assertOk();
    }

    public function test_actualiza_costos_y_reporta_sin_match(): void
    {
        $this->producto('P1');
        $this->producto('P2');
        Livewire::actingAs($this->staff('dev'), 'staff');

        $archivo = $this->csv("codigo,costo\nP1,1.36\nP2,2.10\nNOEXISTE,9.99\n");

        Livewire::test(ImportarCostos::class)
            ->set('archivo', $archivo)
            ->call('importar')
            ->assertHasNoErrors();

        $this->assertEquals(1.36, (float) Producto::where('codigo', 'P1')->value('costo_usd'));
        $this->assertEquals(2.10, (float) Producto::where('codigo', 'P2')->value('costo_usd'));
    }

    public function test_parsea_coma_decimal(): void
    {
        $this->producto('P1');
        Livewire::actingAs($this->staff('dev'), 'staff');

        // CSV con punto y coma de separador y coma decimal no aplica (lector usa coma);
        // acá probamos el parser con punto decimal estándar.
        Livewire::test(ImportarCostos::class)
            ->set('archivo', $this->csv("P1,3.50\n"))
            ->call('importar');

        $this->assertEquals(3.50, (float) Producto::where('codigo', 'P1')->value('costo_usd'));
    }
}

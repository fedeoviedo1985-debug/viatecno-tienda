<?php

namespace Tests\Feature;

use App\Livewire\ColeccionLista;
use App\Models\Producto;
use App\Support\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

// Listado completo de una colección (el "ver todo" de los carruseles de la home).
class ColeccionListaTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $codigo, string $desc, bool $destacado = false): Producto
    {
        $sep = Variante::separar($desc);
        return Producto::create([
            'codigo' => $codigo, 'descripcion' => $desc, 'rubro' => 'SILICON CASE',
            'categoria' => 'fundas', 'grupo' => 'SILICON CASE||' . mb_strtoupper($sep['base']),
            'color' => $sep['color'], 'precio_usd' => 2.0, 'stock' => 5,
            'disponibilidad' => 'disponible', 'activo' => true, 'destacado' => $destacado,
        ]);
    }

    public function test_lista_de_destacados_muestra_solo_los_destacados(): void
    {
        $this->producto('A1', 'SILICON CASE A06 NEGRO', destacado: true);
        $this->producto('B1', 'SILICON CASE A16 NEGRO', destacado: false);

        $grupos = Livewire::test(ColeccionLista::class, ['clave' => 'destacados'])
            ->viewData('items')->map(fn ($v) => $v->first()->grupo)->all();

        $this->assertContains('SILICON CASE||SILICON CASE A06', $grupos);
        $this->assertNotContains('SILICON CASE||SILICON CASE A16', $grupos);
    }

    public function test_la_pagina_de_coleccion_responde_y_muestra_el_titulo(): void
    {
        $this->producto('A1', 'SILICON CASE A06 NEGRO', destacado: true);

        $this->get(route('coleccion', 'destacados'))
            ->assertOk()
            ->assertSee('Destacados');
    }

    public function test_clave_invalida_da_404(): void
    {
        $this->get('/coleccion/no-existe')->assertNotFound();
    }

    public function test_clave_invalida_en_el_componente_aborta(): void
    {
        Livewire::test(ColeccionLista::class, ['clave' => 'no-existe'])->assertNotFound();
    }
}

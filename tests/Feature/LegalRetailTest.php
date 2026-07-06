<?php

namespace Tests\Feature;

use App\Livewire\BotonArrepentimiento;
use App\Models\Arrepentimiento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

// Legal retail: Botón de Arrepentimiento (Res. 424/2020) + páginas legales públicas.
class LegalRetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('arrepentimiento:127.0.0.1');
    }

    public function test_paginas_legales_son_publicas(): void
    {
        $this->get('/arrepentimiento')->assertOk()->assertSee('Botón de arrepentimiento');
        $this->get('/terminos')->assertOk()->assertSee('Términos y condiciones');
        $this->get('/privacidad')->assertOk()->assertSee('Política de privacidad');
    }

    public function test_footer_muestra_el_boton_de_arrepentimiento_en_la_home(): void
    {
        $this->get('/')->assertOk()->assertSee('Botón de arrepentimiento');
    }

    public function test_solicitud_genera_constancia_numerada(): void
    {
        Livewire::test(BotonArrepentimiento::class)
            ->set('nombre', 'Ana Pérez')
            ->set('email', 'ana@example.com')
            ->set('pedido_numero', 'P-000123')
            ->set('detalle', 'Compré unos auriculares el lunes y quiero devolverlos.')
            ->call('enviar')
            ->assertSet('constancia', 'AR-000001')
            ->assertHasNoErrors();

        $reg = Arrepentimiento::first();
        $this->assertSame('AR-000001', $reg->numero);
        $this->assertSame('ana@example.com', $reg->email);
        $this->assertNull($reg->atendido_at);
    }

    public function test_solicitud_incompleta_no_registra(): void
    {
        Livewire::test(BotonArrepentimiento::class)
            ->set('nombre', 'Ana')
            ->set('email', 'no-es-mail')
            ->set('detalle', 'corto')
            ->call('enviar')
            ->assertHasErrors(['email', 'detalle']);

        $this->assertSame(0, Arrepentimiento::count());
    }
}

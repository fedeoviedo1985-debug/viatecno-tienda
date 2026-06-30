<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Component;

class CotizacionDolar extends Component
{
    /** Valor de VENTA del dólar Banco Nación (en pesos). */
    public ?int $venta = null;

    /** Valor de COMPRA (para el tooltip). */
    public ?int $compra = null;

    /** Etiqueta de la fuente efectiva (BNA o respaldo). */
    public string $fuente = 'BNA';

    /** true si el valor servido es un cache viejo (todas las fuentes caídas hace rato). */
    public bool $desactualizado = false;

    public function mount(): void
    {
        $this->cargar();
    }

    /**
     * Trae el dólar Banco Nación (pizarra minorista, no la mayorista del BCRA).
     * Estrategia robusta (no depender de un solo proveedor, lección v52):
     *   1) criptoya → banco "bna" puntual (Banco Nación explícito).
     *   2) Si falla, dolarapi "oficial" como respaldo (coincide con la pizarra BNA).
     *   3) Si todo falla, último valor bueno conocido (cache persistente).
     * Cacheado 30 min; wire:poll refresca la UI cada 10 min.
     */
    public function cargar(): void
    {
        $datos = Cache::remember('dolar_bna', now()->addMinutes(30), function () {
            // 1) Banco Nación explícito vía criptoya (ask=venta, bid=compra).
            $bna = $this->intentarCriptoya('https://criptoya.com/api/bancostodos', 'bna', 'BNA');
            if ($bna) {
                Cache::forever('dolar_bna_at', now()->toIso8601String());
                return $bna;
            }

            // 2) Respaldo: oficial genérico (hoy igual a la pizarra BNA).
            $oficial = $this->intentar('https://dolarapi.com/v1/dolares/oficial', 'oficial');
            if ($oficial) {
                Cache::forever('dolar_bna_at', now()->toIso8601String());
                return $oficial;
            }

            // 3) Último valor bueno conocido (NO actualiza la marca de tiempo: queda viejo).
            return Cache::get('dolar_bna_ultimo');
        });

        if ($datos) {
            $this->venta  = $datos['venta'];
            $this->compra = $datos['compra'] ?? null;
            $this->fuente = $datos['fuente'];
            // Guarda el último valor bueno para sobrevivir caídas de las APIs.
            Cache::forever('dolar_bna_ultimo', $datos);
        }

        // Si el último valor fresco quedó hace más de 12 h, el número es rancio.
        $at = Cache::get('dolar_bna_at');
        $this->desactualizado = $at ? \Carbon\Carbon::parse($at)->diffInHours(now()) >= 12 : false;
    }

    /**
     * Consulta criptoya y toma un banco puntual (ask=venta, bid=compra).
     * null si no responde, no trae el banco, o el valor es absurdo.
     */
    private function intentarCriptoya(string $url, string $banco, string $fuente): ?array
    {
        try {
            $resp = Http::timeout(8)->get($url);
            if (! $resp->ok()) {
                return null;
            }

            $venta = (int) round((float) $resp->json("{$banco}.ask"));
            if ($venta <= 0) {
                return null;
            }

            $compraRaw = $resp->json("{$banco}.bid");

            return [
                'venta'  => $venta,
                'compra' => $compraRaw ? (int) round((float) $compraRaw) : null,
                'fuente' => $fuente,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Consulta una fuente y normaliza compra/venta; null si no responde u order. */
    private function intentar(string $url, string $fuente): ?array
    {
        try {
            $resp = Http::timeout(8)->get($url);
            if (! $resp->ok()) {
                return null;
            }

            $venta = (int) round((float) $resp->json('venta'));
            if ($venta <= 0) {
                return null;
            }

            $compraRaw = $resp->json('compra');

            return [
                'venta'  => $venta,
                'compra' => $compraRaw ? (int) round((float) $compraRaw) : null,
                'fuente' => $fuente,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function render()
    {
        return view('livewire.cotizacion-dolar');
    }
}

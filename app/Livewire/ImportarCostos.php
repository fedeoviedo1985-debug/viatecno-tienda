<?php

namespace App\Livewire;

use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Importador masivo de costos (Dev): subís un Excel/CSV con dos columnas
// (código, costo en USD) y actualiza productos.costo_usd. La web es el maestro
// de costos (Tango no los tiene para el catálogo). Alimenta la rentabilidad.
class ImportarCostos extends Component
{
    use WithFileUploads;

    public $archivo = null;

    public ?array $resultado = null;

    /** Lee el archivo, parsea (código, costo) y actualiza los productos. */
    public function importar(): void
    {
        $this->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:8192'],
        ]);

        $hoja = IOFactory::load($this->archivo->getRealPath())->getActiveSheet()->toArray();

        $actualizados = 0;
        $sinMatch = [];
        $leidos = 0;

        DB::transaction(function () use ($hoja, &$actualizados, &$sinMatch, &$leidos) {
            foreach ($hoja as $fila) {
                $codigo = strtoupper(trim((string) ($fila[0] ?? '')));
                $costo = self::aNumero($fila[1] ?? null);

                // Saltea encabezados / filas sin código o sin costo válido.
                if ($codigo === '' || $costo === null || $costo < 0) {
                    continue;
                }
                $leidos++;

                $afectados = Producto::where('codigo', $codigo)->update(['costo_usd' => $costo]);
                if ($afectados > 0) {
                    $actualizados++;
                } elseif (count($sinMatch) < 20) {
                    $sinMatch[] = $codigo;
                }
            }
        });

        $this->resultado = [
            'leidos'       => $leidos,
            'actualizados' => $actualizados,
            'sin_match'    => $leidos - $actualizados,
            'ejemplos'     => $sinMatch,
        ];
        $this->archivo = null;
    }

    /** Convierte "1,36" / "1.36" / "$1,36" a float; null si no es número. */
    private static function aNumero($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        $s = preg_replace('/[^\d,.\-]/', '', (string) $v);
        if ($s === '' || ! preg_match('/\d/', $s)) {
            return null;
        }
        // Si tiene coma y punto, la coma es separador de miles → se quita.
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace(',', '', $s);
        } else {
            $s = str_replace(',', '.', $s);
        }
        return is_numeric($s) ? (float) $s : null;
    }

    public function render()
    {
        return view('livewire.importar-costos');
    }
}

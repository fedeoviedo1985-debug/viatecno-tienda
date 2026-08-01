<?php

namespace App\Livewire;

use App\Models\Producto;
use App\Support\Atributos;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Importador masivo de productos (Dev o cuenta con permiso). Se sube la plantilla
// completada (código, descripción, rubro, precio USD, disponibilidad) y crea o
// actualiza productos por código, derivando categoría/grupo/color/marca con la
// misma capa de atributos que usa el sync de Tango. La web queda como maestro.
class ImportarProductos extends Component
{
    use WithFileUploads;

    public $archivo = null;

    public ?array $resultado = null;

    private const DISPONIBILIDADES = ['disponible', 'en_camino', 'sin_stock'];

    public function importar(): void
    {
        $this->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:8192'],
        ]);

        $hoja = IOFactory::load($this->archivo->getRealPath())->getActiveSheet()->toArray();

        $creados = 0;
        $actualizados = 0;
        $leidos = 0;
        $errores = [];

        $vistos = [];

        DB::transaction(function () use ($hoja, &$creados, &$actualizados, &$leidos, &$errores, &$vistos) {
            foreach ($hoja as $n => $fila) {
                $codigo = strtoupper(trim((string) ($fila[0] ?? '')));
                $descripcion = trim((string) ($fila[1] ?? ''));
                $rubro = trim((string) ($fila[2] ?? ''));
                $precio = self::aNumero($fila[3] ?? null);
                $disp = strtolower(trim((string) ($fila[4] ?? '')));

                // Saltea el encabezado y las filas vacías.
                if ($codigo === '' || strtoupper($codigo) === 'CODIGO') {
                    continue;
                }
                $leidos++;

                // Código repetido dentro del MISMO archivo: se ignora (avisa) en vez de
                // que la última fila pise a la primera en silencio.
                if (isset($vistos[$codigo])) {
                    if (count($errores) < 15) {
                        $errores[] = "Fila " . ($n + 1) . " ({$codigo}): código duplicado en el archivo (se ignora).";
                    }
                    continue;
                }
                $vistos[$codigo] = true;

                if ($descripcion === '' || $rubro === '') {
                    if (count($errores) < 15) {
                        $errores[] = "Fila " . ($n + 1) . " ({$codigo}): falta descripción o rubro.";
                    }
                    continue;
                }

                $atributos = Atributos::derivar($rubro, $descripcion);
                $datos = [
                    'descripcion'  => $descripcion,
                    'rubro'        => $rubro,
                    'categoria'    => $atributos['categoria'],
                    'subcategoria' => $atributos['subcategoria'],
                    'grupo'        => $atributos['grupo'],
                    'color'        => $atributos['color'],
                    'marca'        => $atributos['marca'],
                    'activo'       => true,
                ];
                if ($precio !== null && $precio > 0) {
                    $datos['precio_usd'] = $precio;
                    // NO se fija el precio: por defecto manda el sync de Tango. El admin puede
                    // fijar un precio puntual desde el editor (checkbox "Precio fijo").
                }
                if (in_array($disp, self::DISPONIBILIDADES, true)) {
                    $datos['disponibilidad'] = $disp;
                    $datos['disp_fijada'] = true;   // override del admin: el re-sync no lo pisa
                }

                $existente = Producto::where('codigo', $codigo)->first();
                if ($existente) {
                    $existente->update($datos);
                    $actualizados++;
                } else {
                    Producto::create($datos + ['codigo' => $codigo, 'disponibilidad' => $datos['disponibilidad'] ?? 'disponible']);
                    $creados++;
                }
            }
        });

        $this->resultado = compact('leidos', 'creados', 'actualizados', 'errores');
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
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = str_replace(',', '', $s);
        } else {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    public function render()
    {
        return view('livewire.importar-productos');
    }
}

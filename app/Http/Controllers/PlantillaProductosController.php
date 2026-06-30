<?php

namespace App\Http\Controllers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Genera la plantilla modelo (Excel) para importar productos. El usuario la
// descarga, la completa y la vuelve a subir en el importador (ImportarProductos).
class PlantillaProductosController extends Controller
{
    /** Columnas de la plantilla, en orden. La 1ª fila (encabezado) NO se importa. */
    public const COLUMNAS = [
        'Codigo',          // requerido — código del artículo (igual al de Tango)
        'Descripcion',     // requerido — describe el producto (modelo, color, etc.)
        'Rubro',           // requerido — define categoría y agrupación
        'Precio USD',      // requerido para publicar — precio de venta en dólares
        'Disponibilidad',  // opcional — disponible | en_camino | sin_stock
    ];

    public function descargar(): StreamedResponse
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Productos');

        // Encabezado.
        foreach (self::COLUMNAS as $i => $titulo) {
            $col = chr(65 + $i);
            $hoja->setCellValue("{$col}1", $titulo);
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }
        $hoja->getStyle('A1:E1')->getFont()->setBold(true);
        $hoja->getStyle('A1:E1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2505A2');
        $hoja->getStyle('A1:E1')->getFont()->getColor()->setRGB('FFFFFF');
        $hoja->getStyle('A1:E1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Filas de ejemplo (se borran al completar; el importador saltea las que
        // no matchean un producto real igual).
        $ejemplos = [
            ['CAES003', 'CASE ESPEJO SM A06', 'SILICON CASE', '1.36', 'disponible'],
            ['V9D188', 'VIDRIO 9D XM NOTE 13', 'VIDRIOS', '0.55', 'disponible'],
            ['CAB010', 'CABLE TIPO C 1 MT', 'CABLES DE DATOS', '0.80', 'sin_stock'],
        ];
        $fila = 2;
        foreach ($ejemplos as $e) {
            foreach ($e as $i => $v) {
                $hoja->setCellValueExplicit(chr(65 + $i) . $fila, $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $fila++;
        }

        // Hoja de instrucciones.
        $ayuda = $libro->createSheet();
        $ayuda->setTitle('Instrucciones');
        $lineas = [
            'CÓMO IMPORTAR PRODUCTOS',
            '',
            '1) Completá una fila por producto en la hoja "Productos".',
            '2) Borrá las filas de ejemplo antes de subir.',
            '3) Guardá el archivo y subilo en Gestión → Productos → Importar.',
            '',
            'COLUMNAS:',
            '• Codigo: requerido. El mismo código del artículo en Tango. Si ya existe, se actualiza; si no, se crea.',
            '• Descripcion: requerido. De acá se deducen modelo, color y agrupación.',
            '• Rubro: requerido. Define la categoría (ej. SILICON CASE, VIDRIOS, CABLES DE DATOS, AURICULARES…).',
            '• Precio USD: precio de venta en dólares (se convierte a pesos con el dólar del día). Usá punto decimal: 1.36',
            '• Disponibilidad: opcional. Valores: disponible | en_camino | sin_stock. Si se deja vacío, queda "disponible".',
            '',
            'NOTA: los productos importados quedan publicados y como maestro de la web (un re-sync de Tango no los pisa en estos campos).',
        ];
        foreach ($lineas as $i => $t) {
            $ayuda->setCellValue('A' . ($i + 1), $t);
        }
        $ayuda->getColumnDimension('A')->setWidth(110);
        $ayuda->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $libro->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, 'plantilla-productos-tecnocel.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

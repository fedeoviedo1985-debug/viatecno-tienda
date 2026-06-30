<?php

namespace App\Support;

use App\Models\Pedido;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Genera el .xlsx del pedido replicando el GENERADOR DE PEDIDOS real, pero SOLO con
// las líneas pedidas (decisión Federico). Header con Cod Cliente / Razón Social /
// Localidad (de Tango) ya completados. Tecnocel lo carga manual en el V52.
// Columnas (igual que el GENERADOR): B=Rubro C=Art(código) D=CANT E=Descripción
//   F=$ G=U$D(unit) H=U$D(subtotal) I=TOTAL. Se imprime apaisado y repite las filas
//   1-7 en cada página (no perder el encabezado/columnas en pedidos largos).
class ExportadorPedido
{
    private const INDIGO = '2505A2';
    private const TINTA = '14132B';

    /** Construye el libro y lo guarda en un archivo temporal. Devuelve la ruta. */
    public static function xlsx(Pedido $pedido): string
    {
        $libro = new Spreadsheet();
        $h = $libro->getActiveSheet();
        $h->setTitle('GENERADOR DE PEDIDOS');

        $localidad = $pedido->localidad ?: ($pedido->cliente?->localidad ?? '');

        // --- Encabezado (espeja el GENERADOR real) ---
        $h->setCellValue('B1', 'Tecnocel Accesorios');
        $h->setCellValue('E1', 'COT. DÓLAR OFICIAL');
        $h->setCellValue('F1', $pedido->dolar);
        $h->setCellValue('C2', 'Cod Cliente');
        $h->setCellValue('E2', $pedido->cod_client);
        $h->setCellValue('F2', 'Fecha');
        $h->setCellValue('G2', $pedido->created_at?->format('d/m/Y'));
        $h->setCellValue('C3', 'Razon Social');
        $h->setCellValue('E3', (string) $pedido->razon_social);
        $h->setCellValue('F3', 'Pedido');
        $h->setCellValue('G3', $pedido->numero);
        $h->setCellValue('C4', 'Localidad');
        $h->setCellValue('E4', $localidad);
        $h->setCellValue('B5', 'TOTAL');
        $h->setCellValue('C5', $pedido->total);
        $h->setCellValue('E5', 'Precios finales IVA incluido');

        $h->getStyle('B1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::INDIGO);
        $h->getStyle('E1')->getFont()->setBold(true)->getColor()->setRGB(self::INDIGO);
        $h->getStyle('C2:C5')->getFont()->setBold(true);
        $h->getStyle('F2:F3')->getFont()->setBold(true);
        $h->getStyle('B5:C5')->getFont()->setBold(true)->getColor()->setRGB(self::TINTA);
        $h->getStyle('C5')->getNumberFormat()->setFormatCode('#,##0');
        $h->getStyle('E5')->getFont()->setItalic(true)->setSize(9);

        // --- Encabezados de columna (fila 7, igual que el GENERADOR) ---
        $cabeceras = ['B' => 'Rubro', 'C' => 'Art', 'D' => 'CANT', 'E' => 'Descripcion', 'F' => '$', 'G' => 'U$D', 'H' => 'U$D', 'I' => 'TOTAL'];
        foreach ($cabeceras as $col => $texto) {
            $h->setCellValue("{$col}7", $texto);
        }
        $h->getStyle('B7:I7')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $h->getStyle('B7:I7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::INDIGO);
        $h->getStyle('B7:I7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // --- Renglones (desde fila 8) ---
        $fila = 8;
        foreach ($pedido->lineas as $l) {
            $usd = (float) $l->precio_usd;
            $h->setCellValue("B{$fila}", $l->rubro);
            $h->setCellValue("C{$fila}", $l->codigo);
            $h->setCellValue("D{$fila}", $l->cantidad);
            $h->setCellValue("E{$fila}", $l->descripcion);
            $h->setCellValue("F{$fila}", $l->precio_pesos);
            $h->setCellValue("G{$fila}", $usd);
            $h->setCellValue("H{$fila}", $usd * $l->cantidad);
            $h->setCellValue("I{$fila}", $l->subtotal);
            $fila++;
        }
        $ultimaDato = $fila - 1;

        // --- Total al pie ---
        $h->setCellValue("H{$fila}", 'TOTAL');
        $h->setCellValue("I{$fila}", $pedido->total);
        $h->getStyle("H{$fila}:I{$fila}")->getFont()->setBold(true)->getColor()->setRGB(self::TINTA);

        // Formatos numéricos: $ y total en pesos enteros; USD con 2 decimales.
        $h->getStyle("F8:F{$fila}")->getNumberFormat()->setFormatCode('#,##0');
        $h->getStyle("I8:I{$fila}")->getNumberFormat()->setFormatCode('#,##0');
        $h->getStyle("G8:H{$fila}")->getNumberFormat()->setFormatCode('#,##0.00');

        $h->getStyle("B7:I{$ultimaDato}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (['B' => 26, 'C' => 12, 'D' => 8, 'E' => 42, 'F' => 12, 'G' => 10, 'H' => 10, 'I' => 14] as $col => $ancho) {
            $h->getColumnDimension($col)->setWidth($ancho);
        }

        // --- Configuración de impresión (igual que el GENERADOR) ---
        // Apaisado, A4, ajustado al ancho de una página, y las filas 1-7 (encabezado +
        // títulos de columna) se repiten arriba de cada página para no perder contexto.
        $ps = $h->getPageSetup();
        $ps->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $ps->setPaperSize(PageSetup::PAPERSIZE_A4);
        $ps->setFitToWidth(1);
        $ps->setFitToHeight(0);   // alto: tantas páginas como haga falta
        $ps->setFitToPage(true);
        $ps->setRowsToRepeatAtTop([1, 7]);
        $ps->setPrintArea("B1:I{$fila}");
        $h->freezePane('A8');     // también en pantalla
        $h->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);

        $ruta = tempnam(sys_get_temp_dir(), 'pedido_') . '.xlsx';
        (new Xlsx($libro))->save($ruta);
        $libro->disconnectWorksheets();

        return $ruta;
    }

    /** Nombre de descarga: "RAZÓN SOCIAL DDMMYY.xlsx" (ej. "HANSEN EDGAR HORACIO 110626"). */
    public static function nombreArchivo(Pedido $pedido): string
    {
        $razon = preg_replace('/[\/\\\\:*?"<>|]+/', ' ', (string) $pedido->razon_social);
        $razon = trim(preg_replace('/\s+/', ' ', $razon));
        $fecha = ($pedido->created_at ?? now())->format('dmy');

        return trim("{$razon} {$fecha}") . '.xlsx';
    }
}

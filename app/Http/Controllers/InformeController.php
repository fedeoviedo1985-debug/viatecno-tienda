<?php

namespace App\Http\Controllers;

use App\Support\AnalisisVentas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Exporta el informe de ventas del período a Excel (Dev/CEO).
class InformeController extends Controller
{
    public function excel(Request $request): BinaryFileResponse
    {
        $desde = Carbon::parse($request->query('desde', Carbon::today()->startOfMonth()->toDateString()))->startOfDay();
        $hasta = Carbon::parse($request->query('hasta', Carbon::today()->toDateString()))->endOfDay();
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        $resumen = AnalisisVentas::resumen(null, $desde, $hasta);

        $ss = new Spreadsheet();
        $s = $ss->getActiveSheet();
        $s->setTitle('Informe');
        $fila = 1;

        $titulo = function ($texto) use ($s, &$fila) {
            $s->setCellValue("A{$fila}", $texto);
            $s->getStyle("A{$fila}")->getFont()->setBold(true)->setSize(12);
            $fila += 1;
        };
        $linea = function (array $cols) use ($s, &$fila) {
            $col = 'A';
            foreach ($cols as $v) {
                $s->setCellValue("{$col}{$fila}", $v);
                $col++;
            }
            $fila += 1;
        };

        $titulo('Informe de ventas');
        $linea(['Período', $desde->format('d/m/Y') . ' al ' . $hasta->format('d/m/Y')]);
        $linea(['Total vendido', $resumen['total']]);
        $linea(['Facturas', $resumen['facturas']]);
        $linea(['Ticket promedio', round($resumen['ticket'])]);
        $fila++;

        $titulo('Artículos más vendidos');
        $linea(['Artículo', 'Unidades', 'Total']);
        foreach (AnalisisVentas::topProductos(null, $desde, $hasta, 50) as $p) {
            $linea([$p->nombre, $p->cant, $p->total]);
        }
        $fila++;

        $titulo('Clientes que más compraron');
        $linea(['Cliente', 'Total']);
        foreach (AnalisisVentas::topClientes(null, $desde, $hasta, 50) as $c) {
            $linea([$c->razon_social, $c->total]);
        }
        $fila++;

        $titulo('Vendedores');
        $linea(['Vendedor', 'Total']);
        foreach (AnalisisVentas::rankingVendedores($desde, $hasta) as $v) {
            $linea([$v->nombre, $v->total]);
        }
        $fila++;

        $titulo('Ventas por categoría');
        $linea(['Categoría', 'Unidades', 'Total']);
        foreach (AnalisisVentas::ventasPorCategoria(null, $desde, $hasta) as $cat) {
            $linea([str_replace('_', ' ', $cat->categoria), $cat->cant, $cat->total]);
        }

        foreach (['A', 'B', 'C'] as $col) {
            $s->getColumnDimension($col)->setAutoSize(true);
        }

        $ruta = tempnam(sys_get_temp_dir(), 'informe') . '.xlsx';
        (new Xlsx($ss))->save($ruta);

        return response()
            ->download($ruta, 'informe-ventas-' . $desde->format('Ymd') . '-' . $hasta->format('Ymd') . '.xlsx')
            ->deleteFileAfterSend();
    }
}

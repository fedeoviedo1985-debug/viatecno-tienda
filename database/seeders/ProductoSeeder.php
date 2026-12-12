<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Support\Atributos;
use Illuminate\Database\Seeder;

// Carga el catalogo desde productos.json (GENERADOR + stock de Tango).
// Re-ejecutable: upsert por codigo. Respeta 'activo'/'destacado'/'orden' ya
// editados en la web (no los pisa en productos existentes).
class ProductoSeeder extends Seeder
{
    /** Categorías cuyos artículos NUEVOS entran ocultos (activo=false) hasta tener foto. */
    public const NUEVOS_OCULTOS = ['fundas', 'vidrios', 'agendas'];

    public function run(): void
    {
        $ruta = database_path('seeders/data/productos.json');
        if (! is_file($ruta)) {
            $this->command->error("No existe {$ruta}. Corre export-productos.ps1 primero.");
            return;
        }

        $crudo = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta));
        $productos = json_decode($crudo, true);
        if (! is_array($productos)) {
            $this->command->error('productos.json invalido.');
            return;
        }

        $this->sincronizar($productos);
    }

    /**
     * Sincroniza el catálogo con lo que vino de Tango (upsert por código + barrido de
     * ausentes). Separado de run() para poder testearlo con datos en memoria.
     *
     * Reglas (decisión Lucas 2026-06-19): **Tango MANDA sobre el stock/disponibilidad**
     * (la web es maestra SOLO del precio). Lo que ya no viene de Tango se marca sin_stock
     * ("fantasma"), salvo los productos web_only. Red de seguridad: si el export viene
     * sospechosamente chico (parcial/truncado) NO se barre nada, para no vaciar el catálogo.
     */
    public function sincronizar(array $productos): void
    {
        $nuevos = 0;
        $actualizados = 0;
        $presentes = [];
        // Tamaño actual del catálogo de Tango (sin los web_only) para el cortacircuitos.
        $activosPrevios = Producto::where('web_only', false)->where('activo', true)->count();

        foreach ($productos as $p) {
            $codigo = trim($p['codigo'] ?? '');
            if ($codigo === '') {
                continue;
            }
            $presentes[] = $codigo;

            $existente = Producto::where('codigo', $codigo)->first();

            $rubro = $p['rubro'] ?? '';
            $datos = Atributos::derivar($rubro, $p['descripcion'] ?? '', $codigo) + [
                'descripcion'    => $p['descripcion'] ?? '',
                'rubro'          => $rubro,
                'precio_usd'     => $p['precio_usd'] ?? 0,
                'precio_pesos'   => $p['precio_pesos'] ?? null,   // Via Tecno: pesos IVA inc. (lista 1)
                'stock'          => $p['stock'] ?? 0,
                'disponibilidad' => Producto::disponibilidadDesdeFlag($p['flag'] ?? ''),
                'ingresado_at'   => ($p['ingresado_at'] ?? null) ?: null,
            ];

            // Alícuota de IVA de Tango (STA11.COD_IVA): la usa la factura ARCA. Si el export es
            // viejo y no la trae, no se toca (default 21).
            if (isset($p['iva']) && in_array((float) $p['iva'], [0.0, 10.5, 21.0, 27.0], true)) {
                $datos['iva_porcentaje'] = (float) $p['iva'];
            }

            // Marca del PRODUCTO clasificada en Tango (JBL, LOGITECH…): gana sobre la
            // heurística por descripción, pensada para marcas de teléfono en fundas.
            if (! empty($p['marca'])) {
                $datos['marca'] = $p['marca'];
            }

            if ($existente) {
                // Precio: la WEB es maestra (edición / modificador). Tango NO lo pisa.
                if ($existente->precio_fijado) {
                    unset($datos['precio_usd'], $datos['precio_pesos']);
                }
                // REPOSICIÓN: si estaba sin unidades vendibles y ahora vuelve a haber,
                // se sella la fecha (la usa `altas:listar` para el informe de reposiciones).
                $teniaStock = $existente->disponibilidad === 'disponible'
                    && ((int) $existente->stock - (int) $existente->reservado) > 0;
                $tendraStock = $datos['disponibilidad'] === 'disponible'
                    && ((int) $datos['stock'] - (int) $existente->reservado) > 0;
                if (! $teniaStock && $tendraStock) {
                    $datos['repuesto_at'] = now();
                }
                // Stock/disponibilidad: SIEMPRE desde Tango (ya NO se respeta disp_fijada).
                $existente->fill($datos)->save();
                $actualizados++;
            } else {
                // Fundas, vidrios y agendas NUEVOS entran OCULTOS: se publican a mano desde el panel
                // cuando se verifica el stock y se carga la foto (decisión Federico 05/12/2026).
                // El resto de los rubros entra activo como siempre.
                $activo = ! in_array($datos['categoria'] ?? '', self::NUEVOS_OCULTOS, true);
                Producto::create($datos + ['codigo' => $codigo, 'activo' => $activo]);
                $nuevos++;
            }
        }

        $this->barrerFantasma($presentes, $activosPrevios);

        $this->command?->info("Productos: {$nuevos} nuevos, {$actualizados} actualizados.");
    }

    /**
     * Marca sin_stock los productos de Tango que ya NO vinieron en el export (descontinuados),
     * para no vender lo que no hay. NO toca los web_only. Cortacircuitos: si el export trae
     * menos de la mitad del catálogo previo, asume export parcial y NO desactiva nada.
     */
    private function barrerFantasma(array $presentes, int $activosPrevios): void
    {
        if ($presentes === [] || count($presentes) < (int) ($activosPrevios * 0.5)) {
            $this->command?->warn('Barrido fantasma OMITIDO: el export trae menos de la mitad del catálogo previo (posible export parcial). No se desactivó nada.');
            return;
        }

        $apagados = Producto::where('web_only', false)
            ->whereNotIn('codigo', $presentes)
            ->where('disponibilidad', '!=', 'sin_stock')
            ->update(['disponibilidad' => 'sin_stock', 'stock' => 0]);

        if ($apagados > 0) {
            $this->command?->info("Fantasma: {$apagados} artículos ausentes en Tango → sin stock.");
        }
    }
}

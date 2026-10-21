<?php

namespace Database\Seeders;

use App\Models\Producto;
use Illuminate\Database\Seeder;

// Carga las FICHAS TÉCNICAS curadas desde specs.json (investigación asistida,
// verificada contra el modelo exacto). Se aplica por GRUPO: todas las variantes
// de color comparten la ficha. Re-ejecutable: el JSON es la fuente de verdad
// (corregí ahí y volvé a correr). El sync de Tango NUNCA toca estos campos.
// Una ficha editada A MANO en /gestion/fichas (specs_manual) NO se pisa.
class SpecsSeeder extends Seeder
{
    /** Ruta alternativa del JSON (tests). null = database/seeders/data/specs.json. */
    public static ?string $ruta = null;

    public function run(): void
    {
        $ruta = self::$ruta ?? database_path('seeders/data/specs.json');
        if (! is_file($ruta)) {
            $this->command->error("No existe {$ruta}.");
            return;
        }

        $items = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($ruta)), true);
        if (! is_array($items)) {
            $this->command->error('specs.json inválido.');
            return;
        }

        $aplicadas = 0;
        $sinGrupo = 0;
        $protegidas = 0;
        foreach ($items as $it) {
            $grupo = trim($it['grupo'] ?? '');
            $specs = trim($it['specs'] ?? '');
            if ($grupo === '' || $specs === '') {
                continue;
            }

            $n = Producto::where('grupo', $grupo)->where('specs_manual', false)->update([
                'descripcion_tecnica' => $specs,
                'spec_fuente'         => $it['fuente'] ?? null,
            ]);

            // El título investigado ("JBL Flip 6") mejora el nombre comercial heurístico,
            // pero NO pisa uno cargado a mano en el admin.
            // El título se investiga sobre UNA variante y suele traer su color; si el grupo
            // tiene varios colores se le saca, porque la web ya agrega " · Color" de cada
            // variante (antes el M196 negro salía como "...Bluetooth blanco").
            $titulo = trim((string) ($it['titulo'] ?? ''));
            if ($n > 0 && $titulo !== '') {
                $colores = Producto::where('grupo', $grupo)->whereNotNull('color')->where('color', '!=', '')
                    ->distinct()->count('color');
                $nombre = $colores > 1 ? self::sinColor($titulo) : $titulo;

                Producto::where('grupo', $grupo)->where('specs_manual', false)
                    ->where(fn ($q) => $q->whereNull('nombre_comercial')->orWhere('nombre_comercial', '')
                        ->orWhere('nombre_comercial', $titulo))   // el que puso este seeder con el color de otra variante
                    ->update(['nombre_comercial' => $nombre]);
            }

            if ($n > 0) {
                $aplicadas++;
            } elseif (Producto::where('grupo', $grupo)->where('specs_manual', true)->exists()) {
                $protegidas++;   // ficha editada a mano: se respeta
            } else {
                $sinGrupo++;
            }
        }

        $this->command?->info("Fichas técnicas: {$aplicadas} grupos actualizados"
            . ($protegidas ? ", {$protegidas} manuales respetadas" : '')
            . ($sinGrupo ? ", {$sinGrupo} sin match de grupo (revisar)" : '') . '.');
    }

    private const COLORES = 'negro|negra|blanco|blanca|rosa|rosado|azul|rojo|roja|verde|gris|lila|violeta|amarillo|naranja|celeste|dorado|dorada|plateado|plata|menta|turquesa|fucsia|beige|marr[oó]n|grafito|coral|morado|p[uú]rpura|black|white|blue|red|green|grey|gray|pink|silver|gold';

    /** Saca el color del título: "X Negro", "X — gris", "X - Violeta", "X (blanco)", "X Negro/Rojo". */
    public static function sinColor(string $titulo): string
    {
        $c = '(?:' . self::COLORES . ')';
        $t = preg_replace("/\\s*\\((?:$c)(?:\\s*\\/\\s*$c)*\\)/iu", '', $titulo);
        $t = preg_replace("/\\s*[—–-]?\\s*\\b$c(?:\\s*\\/\\s*$c)*\\b(?=\\s*(?:[—–-]|\\(|$))/iu", '', $t);
        $t = trim(preg_replace('/\\s{2,}/u', ' ', $t));

        return $t !== '' ? $t : $titulo;
    }
}

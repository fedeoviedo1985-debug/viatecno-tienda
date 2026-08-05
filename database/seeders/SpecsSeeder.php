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
            if ($n > 0 && trim((string) ($it['titulo'] ?? '')) !== '') {
                Producto::where('grupo', $grupo)->where('specs_manual', false)
                    ->where(fn ($q) => $q->whereNull('nombre_comercial')->orWhere('nombre_comercial', ''))
                    ->update(['nombre_comercial' => trim($it['titulo'])]);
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
}

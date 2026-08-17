<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fecha en que un articulo VOLVIO a tener stock vendible (paso de 0 a positivo).
// La escribe el sync; sirve para responder "que se repuso en los ultimos N dias"
// sin tener que reconstruirlo comparando backups.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('productos', 'repuesto_at')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->timestamp('repuesto_at')->nullable()->after('ingresado_at');
                $table->index('repuesto_at');
            });
        }
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropIndex(['repuesto_at']);
            $table->dropColumn('repuesto_at');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Participación societaria del CEO (Fase E4 — ganancias privadas).
// Cada socio carga SU % y ve solo SU parte; nadie ve el % ni la ganancia del otro.
// (A nivel app: el panel solo consulta al usuario logueado. Límite honesto: quien
//  tenga acceso a la BD/hosting puede ver el dato; cifrado por-socio sería over-eng.)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('porcentaje_socio', 5, 2)->default(0)->after('sueldo_basico');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('porcentaje_socio');
        });
    }
};

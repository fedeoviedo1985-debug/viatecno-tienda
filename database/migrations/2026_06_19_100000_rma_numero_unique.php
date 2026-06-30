<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El número de RMA (R-0000X) no tenía índice único: bajo concurrencia podían salir
// dos con el mismo número (y pisarse las fotos en disco). Se hace nullable + unique:
// el número pasa a derivarse del id autoincremental (único garantizado), y el índice
// es la red de seguridad a nivel base de datos. MySQL permite varios NULL en un
// unique, así que el null transitorio entre el insert y el save no colisiona.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rmas', function (Blueprint $table) {
            $table->string('numero', 12)->nullable()->change();
            $table->unique('numero');
        });
    }

    public function down(): void
    {
        Schema::table('rmas', function (Blueprint $table) {
            $table->dropUnique(['numero']);
        });
    }
};

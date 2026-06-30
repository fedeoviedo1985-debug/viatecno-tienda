<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// El changelog ahora guarda fecha Y HORA de cuándo se hizo cada cosa.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('changelog', function (Blueprint $table) {
            $table->dateTime('fecha')->change();
        });
    }

    public function down(): void
    {
        Schema::table('changelog', function (Blueprint $table) {
            $table->date('fecha')->change();
        });
    }
};

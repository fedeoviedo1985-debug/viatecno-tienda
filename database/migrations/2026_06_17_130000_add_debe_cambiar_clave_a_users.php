<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Cambio de clave OBLIGATORIO también para el staff (antes solo los clientes lo
// tenían). El default es false (así los usuarios creados en tests no quedan
// forzados y no rompen la suite), pero a TODO el personal que ya existe se lo pone
// en true: todos arrancan con la clave inicial 'tecnocel' y deben cambiarla.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('debe_cambiar_clave')->default(false)->after('password');
        });

        // Forzar a todo el staff ACTUAL a cambiar su clave inicial.
        DB::table('users')->update(['debe_cambiar_clave' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('debe_cambiar_clave');
        });
    }
};

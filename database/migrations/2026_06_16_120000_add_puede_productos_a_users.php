<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Permiso por cuenta para gestionar/importar productos (además del Dev, que
// siempre puede). Lo concede/revoca el Dev desde el panel Personal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('puede_productos')->default(false)->after('cod_vended');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('puede_productos');
        });
    }
};

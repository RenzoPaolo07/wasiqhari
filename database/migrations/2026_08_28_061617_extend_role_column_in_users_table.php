<?php
// database/migrations/YYYY_MM_DD_HHMMSS_extend_role_column_in_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Cambiar el tamaño del campo role a 50 caracteres
            $table->string('role', 50)->default('usuario')->change();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('usuario')->change();
        });
    }
};
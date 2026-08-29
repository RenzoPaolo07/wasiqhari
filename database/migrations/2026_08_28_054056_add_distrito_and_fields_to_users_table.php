<?php
// database/migrations/YYYY_MM_DD_HHMMSS_add_distrito_and_fields_to_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // Agregar campos faltantes
            if (!Schema::hasColumn('users', 'distrito')) {
                $table->string('distrito')->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'dni')) {
                $table->string('dni', 20)->nullable()->after('distrito');
            }
            if (!Schema::hasColumn('users', 'telefono')) {
                $table->string('telefono', 20)->nullable()->after('dni');
            }
            if (!Schema::hasColumn('users', 'direccion')) {
                $table->string('direccion')->nullable()->after('telefono');
            }
            if (!Schema::hasColumn('users', 'foto')) {
                $table->string('foto')->nullable()->after('direccion');
            }
            if (!Schema::hasColumn('users', 'fecha_nacimiento')) {
                $table->date('fecha_nacimiento')->nullable()->after('foto');
            }
            if (!Schema::hasColumn('users', 'genero')) {
                $table->string('genero', 20)->nullable()->after('fecha_nacimiento');
            }

            // Agregar índices para búsquedas
            $table->index('role');
            $table->index('distrito');
            $table->index('dni');
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'distrito', 'dni', 'telefono', 'direccion', 
                'foto', 'fecha_nacimiento', 'genero'
            ]);
        });
    }
};
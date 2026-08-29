<?php
// database/migrations/YYYY_MM_DD_HHMMSS_add_nivel_riesgo_to_adultos_mayores_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('adultos_mayores', function (Blueprint $table) {
            if (!Schema::hasColumn('adultos_mayores', 'nivel_riesgo')) {
                $table->enum('nivel_riesgo', ['Muy Bajo', 'Bajo', 'Medio', 'Alto'])->default('Bajo')->after('estado_salud');
            }
        });
    }

    public function down()
    {
        Schema::table('adultos_mayores', function (Blueprint $table) {
            $table->dropColumn('nivel_riesgo');
        });
    }
};
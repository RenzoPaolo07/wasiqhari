<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $originalSqlMode = DB::selectOne('SELECT @@SESSION.sql_mode AS mode')->mode ?? null;
            DB::statement("SET SESSION sql_mode = ''");

            try {
                // Limpiar fechas '0000-00-00' heredadas que bloquean ALTER TABLE en MySQL estricto
                DB::statement("UPDATE `adultos_mayores` SET `fecha_registro` = COALESCE(DATE(`created_at`), CURDATE()) WHERE `fecha_registro` = '0000-00-00' OR `fecha_registro` IS NULL");
                DB::statement("UPDATE `adultos_mayores` SET `fecha_nacimiento` = '1950-01-01' WHERE `fecha_nacimiento` = '0000-00-00' OR `fecha_nacimiento` IS NULL");

                if (!Schema::hasColumn('adultos_mayores', 'user_id')) {
                    Schema::table('adultos_mayores', function (Blueprint $table) {
                        $table->unsignedBigInteger('user_id')->nullable()->after('id');
                    });
                }

                $fkExists = DB::table('information_schema.TABLE_CONSTRAINTS')
                    ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                    ->where('TABLE_NAME', 'adultos_mayores')
                    ->where('CONSTRAINT_NAME', 'adultos_mayores_user_id_foreign')
                    ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                    ->exists();

                if (!$fkExists) {
                    Schema::table('adultos_mayores', function (Blueprint $table) {
                        $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                    });
                }
            } finally {
                if ($originalSqlMode !== null) {
                    DB::statement('SET SESSION sql_mode = ?', [$originalSqlMode]);
                }
            }

            return;
        }

        if (!Schema::hasColumn('adultos_mayores', 'user_id')) {
            Schema::table('adultos_mayores', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('adultos_mayores', 'user_id')) {
            Schema::table('adultos_mayores', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};

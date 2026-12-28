<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('asamblea_asistencias_registro')) {
            Schema::table('asamblea_asistencias_registro', function (Blueprint $table) {
                if (! Schema::hasColumn('asamblea_asistencias_registro', 'telefono')) {
                    $table->string('telefono', 40)->nullable()->after('email');
                }
                if (! Schema::hasColumn('asamblea_asistencias_registro', 'modalidad_asistencia')) {
                    $table->string('modalidad_asistencia', 20)->default('virtual')->after('tipo_participacion');
                }
                if (! Schema::hasColumn('asamblea_asistencias_registro', 'propietario_representado')) {
                    $table->string('propietario_representado', 160)->nullable()->after('modalidad_asistencia');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('asamblea_asistencias_registro')) {
            Schema::table('asamblea_asistencias_registro', function (Blueprint $table) {
                $cols = array_filter(
                    ['telefono', 'modalidad_asistencia', 'propietario_representado'],
                    fn ($col) => Schema::hasColumn('asamblea_asistencias_registro', $col)
                );
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

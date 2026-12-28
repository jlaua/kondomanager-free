<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('condomini') && ! Schema::hasColumn('condomini', 'requerir_selfie_dni_default')) {
            Schema::table('condomini', function (Blueprint $table) {
                $table->boolean('requerir_selfie_dni_default')->default(false)->after('modo_votacion_default');
            });
        }

        if (Schema::hasTable('asamblea_votaciones') && ! Schema::hasColumn('asamblea_votaciones', 'requerir_selfie_dni')) {
            Schema::table('asamblea_votaciones', function (Blueprint $table) {
                $table->boolean('requerir_selfie_dni')->default(false)->after('ocultar_resultados_hasta_cierre');
            });
        }

        if (Schema::hasTable('asamblea_votacion_electores') && ! Schema::hasColumn('asamblea_votacion_electores', 'selfie_dni_path')) {
            Schema::table('asamblea_votacion_electores', function (Blueprint $table) {
                $table->string('selfie_dni_path', 255)->nullable()->after('voto_emitido_en');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('asamblea_votacion_electores') && Schema::hasColumn('asamblea_votacion_electores', 'selfie_dni_path')) {
            Schema::table('asamblea_votacion_electores', function (Blueprint $table) {
                $table->dropColumn('selfie_dni_path');
            });
        }
        if (Schema::hasTable('asamblea_votaciones') && Schema::hasColumn('asamblea_votaciones', 'requerir_selfie_dni')) {
            Schema::table('asamblea_votaciones', function (Blueprint $table) {
                $table->dropColumn('requerir_selfie_dni');
            });
        }
        if (Schema::hasTable('condomini') && Schema::hasColumn('condomini', 'requerir_selfie_dni_default')) {
            Schema::table('condomini', function (Blueprint $table) {
                $table->dropColumn('requerir_selfie_dni_default');
            });
        }
    }
};

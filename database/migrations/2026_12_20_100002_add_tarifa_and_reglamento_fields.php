<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lecturas_medidores', function (Blueprint $table) {
            $table->decimal('precio_unitario', 10, 4)->default(4.0750)->after('consumo');
            $table->decimal('monto_calculado', 12, 2)->default(0)->after('precio_unitario');
        });

        Schema::table('areas_comunes', function (Blueprint $table) {
            $table->string('tipo_espacio', 40)->default('otro')->after('nombre');
        });

        Schema::table('reservas_areas_comunes', function (Blueprint $table) {
            $table->boolean('acepto_reglamento')->default(true)->after('notas_residente');
        });
    }

    public function down(): void
    {
        Schema::table('reservas_areas_comunes', function (Blueprint $table) {
            $table->dropColumn('acepto_reglamento');
        });

        Schema::table('areas_comunes', function (Blueprint $table) {
            $table->dropColumn('tipo_espacio');
        });

        Schema::table('lecturas_medidores', function (Blueprint $table) {
            $table->dropColumn(['precio_unitario', 'monto_calculado']);
        });
    }
};

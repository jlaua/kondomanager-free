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
        Schema::create('areas_comunes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('aforo_maximo')->nullable();
            $table->time('hora_apertura')->default('08:00:00');
            $table->time('hora_cierre')->default('22:00:00');
            $table->unsignedInteger('duracion_maxima_minutos')->default(240);
            $table->unsignedInteger('anticipacion_maxima_dias')->default(30);
            $table->unsignedInteger('max_reservas_activas_unidad')->default(2);
            $table->decimal('tarifa', 10, 2)->default(0.00);
            $table->boolean('requiere_aprobacion')->default(true);
            $table->text('reglamento')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['condominio_id', 'activa']);
        });

        Schema::create('reservas_areas_comunes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_comun_id')->constrained('areas_comunes')->cascadeOnDelete();
            $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
            $table->foreignId('immobile_id')->constrained('immobili')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('fecha')->index();
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->unsignedInteger('cantidad_invitados')->nullable();
            $table->string('estado', 20)->default('pendiente')->index();
            $table->decimal('monto_tarifa', 10, 2)->default(0.00);
            $table->text('notas_residente')->nullable();
            $table->text('motivo_resolucion')->nullable();
            $table->foreignId('resuelto_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resuelto_en')->nullable();
            $table->timestamps();

            $table->index(['area_comun_id', 'fecha', 'estado'], 'idx_reservas_area_fecha_estado');
            $table->index(['condominio_id', 'fecha'], 'idx_reservas_condominio_fecha');
            $table->index(['immobile_id', 'estado'], 'idx_reservas_immobile_estado');
        });

        Schema::create('bloqueos_areas_comunes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_comun_id')->constrained('areas_comunes')->cascadeOnDelete();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->string('motivo', 255);
            $table->foreignId('creado_por')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['area_comun_id', 'fecha_inicio', 'fecha_fin'], 'idx_bloqueos_area_rango');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueos_areas_comunes');
        Schema::dropIfExists('reservas_areas_comunes');
        Schema::dropIfExists('areas_comunes');
    }
};

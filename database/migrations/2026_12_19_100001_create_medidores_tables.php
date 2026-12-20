<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('medidores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominio_id')
                ->constrained('condomini')
                ->cascadeOnDelete();
            $table->foreignId('immobile_id')
                ->constrained('immobili')
                ->cascadeOnDelete();
            $table->string('tipo', 20); // agua, luz, gas
            $table->string('codigo', 100);
            $table->string('unidad_medida', 20)->default('m3'); // m3, kWh
            $table->decimal('lectura_inicial', 12, 3)->default(0);
            $table->boolean('activo')->default(true);
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['condominio_id', 'activo'], 'medidores_condominio_activo_idx');
            $table->index(['immobile_id', 'tipo'], 'medidores_immobile_tipo_idx');
            $table->index(['condominio_id', 'codigo'], 'medidores_condominio_codigo_idx');
        });

        Schema::create('lecturas_medidores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medidor_id')
                ->constrained('medidores')
                ->cascadeOnDelete();
            $table->string('periodo', 7)->index(); // YYYY-MM
            $table->date('fecha_lectura');
            $table->decimal('lectura_anterior', 12, 3);
            $table->decimal('lectura_actual', 12, 3);
            $table->decimal('consumo', 12, 3);
            $table->boolean('es_reemplazo_medidor')->default(false);
            $table->string('estado', 20)->default('validada'); // validada, pendiente, rechazada
            $table->string('foto_path')->nullable();
            $table->foreignId('registrado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['medidor_id', 'periodo'], 'lecturas_medidor_periodo_idx');
            $table->index(['medidor_id', 'fecha_lectura'], 'lecturas_medidor_fecha_idx');
            $table->index('estado', 'lecturas_estado_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lecturas_medidores');
        Schema::dropIfExists('medidores');
    }
};

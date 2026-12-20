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
        Schema::create('invitaciones_visitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
            $table->foreignId('immobile_id')->constrained('immobili')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('codigo_acceso', 24)->unique();
            $table->string('nombre_visitante');
            $table->string('tipo_documento', 20)->default('DNI'); // DNI, CE, Pasaporte
            $table->string('numero_documento', 40);
            $table->string('empresa')->nullable();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->string('motivo', 50)->default('Visita'); // Visita, Airbnb, Trabajo, Empleado, Reunión social, Salud, Entrega, Otros
            $table->boolean('requiere_estacionamiento')->default(false);
            $table->string('placa_vehiculo', 20)->nullable();
            $table->json('acompanantes')->nullable();
            $table->text('observacion')->nullable();
            $table->string('estado', 20)->default('activa'); // activa, usada, cancelada, vencida
            $table->timestamp('asistio_en')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['condominio_id', 'estado']);
            $table->index(['immobile_id', 'fecha_inicio']);
            $table->index('numero_documento');
            $table->index('placa_vehiculo');
        });

        Schema::create('paquetes_conserjeria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
            $table->foreignId('immobile_id')->constrained('immobili')->cascadeOnDelete();
            $table->string('descripcion');
            $table->string('remitente')->nullable();
            $table->string('recibido_por');
            $table->dateTime('hora_llegada');
            $table->string('estado', 25)->default('en_conserjeria'); // en_conserjeria, entregado
            $table->dateTime('hora_entrega')->nullable();
            $table->string('recogido_por')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('registrado_por')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['condominio_id', 'estado']);
            $table->index(['immobile_id', 'estado']);
            $table->index('hora_llegada');
        });

        Schema::create('vehiculos_residentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
            $table->foreignId('immobile_id')->constrained('immobili')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('placa', 20);
            $table->string('marca')->nullable();
            $table->string('modelo')->nullable();
            $table->string('color')->nullable();
            $table->string('tipo', 20)->default('auto'); // auto, camioneta, moto, bicicleta
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['condominio_id', 'placa']);
            $table->index(['immobile_id', 'activo']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiculos_residentes');
        Schema::dropIfExists('paquetes_conserjeria');
        Schema::dropIfExists('invitaciones_visitas');
    }
};

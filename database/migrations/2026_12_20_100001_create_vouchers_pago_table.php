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
        Schema::create('vouchers_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
            $table->foreignId('immobile_id')->constrained('immobili')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('periodo', 7)->index();
            $table->string('banco', 40)->index();
            $table->string('numero_operacion', 100)->index();
            $table->date('fecha_pago');
            $table->decimal('monto', 12, 2);
            $table->string('comprobante_path')->nullable();
            $table->string('estado', 20)->default('pendiente')->index();
            $table->text('comentario_residente')->nullable();
            $table->text('comentario_admin')->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_en')->nullable();
            $table->timestamps();

            $table->index(['condominio_id', 'periodo', 'estado'], 'vouchers_pago_condo_periodo_estado_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers_pago');
    }
};

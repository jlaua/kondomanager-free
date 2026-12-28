<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('condomini') && ! Schema::hasColumn('condomini', 'modo_votacion_default')) {
            Schema::table('condomini', function (Blueprint $table) {
                $table->string('modo_votacion_default', 20)->default('alicuota');
            });
        }

        if (! Schema::hasTable('asamblea_votaciones')) {
            Schema::create('asamblea_votaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
                $table->string('titulo', 200);
                $table->text('descripcion')->nullable();
                $table->string('codigo_publico', 60)->unique();
                $table->string('modo_computo', 20)->default('alicuota'); // alicuota, unidad
                $table->dateTime('inicia_en');
                $table->dateTime('termina_en');
                $table->boolean('ocultar_resultados_hasta_cierre')->default(true);
                $table->string('estado', 20)->default('abierta'); // borrador, abierta, cerrada
                $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('asamblea_votacion_opciones')) {
            Schema::create('asamblea_votacion_opciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('votacion_id')->constrained('asamblea_votaciones')->cascadeOnDelete();
                $table->string('titulo', 160);
                $table->string('descripcion', 500)->nullable();
                $table->unsignedInteger('orden')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('asamblea_votacion_electores')) {
            Schema::create('asamblea_votacion_electores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('votacion_id')->constrained('asamblea_votaciones')->cascadeOnDelete();
                $table->foreignId('immobile_id')->nullable()->constrained('immobili')->nullOnDelete();
                $table->string('unidad_texto', 40);
                $table->string('nombre_elector', 160);
                $table->string('email', 160);
                $table->decimal('alicuota_porcentaje', 8, 4)->default(0);
                $table->boolean('habilitado')->default(true);
                $table->string('token_acceso', 64)->unique();
                $table->timestamp('invitacion_enviada_en')->nullable();
                $table->timestamp('voto_emitido_en')->nullable();
                $table->timestamps();
                $table->unique(['votacion_id', 'unidad_texto']);
            });
        }

        if (! Schema::hasTable('asamblea_votacion_urnas')) {
            Schema::create('asamblea_votacion_urnas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('votacion_id')->constrained('asamblea_votaciones')->cascadeOnDelete();
                $table->foreignId('opcion_id')->constrained('asamblea_votacion_opciones')->cascadeOnDelete();
                $table->decimal('peso_alicuota', 8, 4)->default(0);
                $table->unsignedInteger('peso_unidad')->default(1);
                $table->string('codigo_recibo', 32)->unique();
                $table->timestamp('emitido_en');
                $table->timestamps();
                $table->index(['votacion_id', 'opcion_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asamblea_votacion_urnas');
        Schema::dropIfExists('asamblea_votacion_electores');
        Schema::dropIfExists('asamblea_votacion_opciones');
        Schema::dropIfExists('asamblea_votaciones');

        if (Schema::hasTable('condomini') && Schema::hasColumn('condomini', 'modo_votacion_default')) {
            Schema::table('condomini', function (Blueprint $table) {
                $table->dropColumn('modo_votacion_default');
            });
        }
    }
};

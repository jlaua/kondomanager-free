<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('asamblea_enlaces_sesion')) {
            Schema::create('asamblea_enlaces_sesion', function (Blueprint $table) {
                $table->id();
                $table->foreignId('condominio_id')->constrained('condomini')->cascadeOnDelete();
                $table->string('titulo', 200);
                $table->text('descripcion')->nullable();
                $table->dateTime('fecha_hora');
                $table->string('enlace_videollamada', 500)->nullable();
                $table->string('codigo_publico', 40)->unique();
                $table->string('estado', 20)->default('abierta'); // abierta, en_curso, cerrada
                $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('asamblea_asistencias_registro')) {
            Schema::create('asamblea_asistencias_registro', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sesion_id')->constrained('asamblea_enlaces_sesion')->cascadeOnDelete();
                $table->foreignId('immobile_id')->nullable()->constrained('immobili')->nullOnDelete();
                $table->string('unidad_texto', 40);
                $table->string('nombre_asistente', 160);
                $table->string('dni', 30);
                $table->string('email', 160);
                $table->string('tipo_participacion', 30)->default('propietario'); // propietario, carta_poder, inquilino, invitado
                $table->decimal('alicuota_porcentaje', 8, 4)->default(0);
                $table->string('carta_poder_path', 255)->nullable();
                $table->string('estado_validacion', 20)->default('confirmado'); // confirmado, pendiente, observado
                $table->timestamp('check_in_en')->nullable();
                $table->text('observaciones')->nullable();
                $table->timestamps();
                $table->index(['sesion_id', 'unidad_texto']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asamblea_asistencias_registro');
        Schema::dropIfExists('asamblea_enlaces_sesion');
    }
};

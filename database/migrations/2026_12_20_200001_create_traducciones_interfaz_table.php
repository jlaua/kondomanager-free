<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('traducciones_interfaz')) {
            return;
        }

        Schema::create('traducciones_interfaz', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 10)->index();
            $table->string('texto_original', 500);
            $table->string('texto_traducido', 500);
            $table->string('modulo', 60)->nullable()->index();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['locale', 'texto_original'], 'trad_locale_original_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traducciones_interfaz');
    }
};

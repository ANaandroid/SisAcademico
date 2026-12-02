<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RF-A11: nota (0–20, escala vigesimal) de cada estudiante en cada evaluación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluacion_id')->constrained('evaluaciones')->cascadeOnDelete();
            // restrict: un estudiante con notas no se retira sin más (se conserva el registro).
            $table->foreignId('matriculado_id')->constrained('matriculados')->restrictOnDelete();
            $table->unsignedTinyInteger('nota');
            $table->timestamps();
            $table->unique(['evaluacion_id', 'matriculado_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones');
    }
};

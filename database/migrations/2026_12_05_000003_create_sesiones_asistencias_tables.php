<?php

use App\Enums\EstadoAsistencia;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RF-A12: sesiones de clase y asistencia de cada estudiante (RA-03). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->constrained('asignaciones')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('tema', 150)->nullable();
            $table->timestamps();
            $table->unique(['asignacion_id', 'fecha']);
        });

        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_id')->constrained('sesiones')->cascadeOnDelete();
            $table->foreignId('matriculado_id')->constrained('matriculados')->restrictOnDelete();
            $table->string('estado', 12)->default(EstadoAsistencia::PRESENTE->value);
            $table->timestamps();
            $table->unique(['sesion_id', 'matriculado_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias');
        Schema::dropIfExists('sesiones');
    }
};

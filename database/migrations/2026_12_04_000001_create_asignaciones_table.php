<?php

use App\Enums\EstadoAsignacion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RF-A05: qué docente dicta cada curso (y sección) en cada período. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->foreignId('curso_id')->constrained('cursos')->restrictOnDelete();
            $table->foreignId('docente_id')->constrained('docentes')->restrictOnDelete();
            $table->char('seccion', 1)->default('A');
            // abierta → cerrada (docente cierra notas) → aprobada (jefe) → enviada (a Matrícula). RA-06.
            $table->string('estado', 10)->default(EstadoAsignacion::ABIERTA->value);
            $table->timestamps();
            $table->unique(['periodo_id', 'curso_id', 'seccion']);
            $table->index(['docente_id', 'periodo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones');
    }
};

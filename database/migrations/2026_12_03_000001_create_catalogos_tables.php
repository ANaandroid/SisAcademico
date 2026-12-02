<?php

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoPeriodo;
use App\Enums\OrigenDato;
use App\Enums\TipoMatriculado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réplicas de los datos del Sistema de Matrículas (dueño de los datos). ref_id es el id allá;
 * origen = local identifica lo registrado aquí cuando se trabaja sin conexión.
 */
return new class extends Migration
{
    private function replica(Blueprint $table): void
    {
        $table->unsignedBigInteger('ref_id')->nullable()->unique();
        $table->string('origen', 10)->default(OrigenDato::LOCAL->value);
        $table->timestamp('sincronizado_en')->nullable();
    }

    public function up(): void
    {
        Schema::create('programas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150)->unique();
            $table->unsignedTinyInteger('duracion_ciclos')->default(6);
            $table->boolean('activo')->default(true);
            $this->replica($table);
            $table->timestamps();
        });

        Schema::create('periodos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 10)->unique();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('estado', 10)->default(EstadoPeriodo::INACTIVO->value);
            $this->replica($table);
            $table->timestamps();
        });

        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programa_id')->constrained('programas')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->unsignedTinyInteger('ciclo');
            $table->unsignedTinyInteger('creditos')->default(0);
            $table->unsignedTinyInteger('horas')->default(0); // horas semanales
            $table->boolean('activo')->default(true);
            $this->replica($table);
            $table->timestamps();
            $table->unique(['programa_id', 'ciclo', 'nombre']);
        });

        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->char('dni', 8)->unique();
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->foreignId('programa_id')->constrained('programas')->restrictOnDelete();
            $table->unsignedTinyInteger('ciclo_actual')->default(1);
            $table->string('estado', 10)->default(EstadoEstudiante::ACTIVO->value);
            $this->replica($table);
            $table->timestamps();
            $table->index(['apellidos', 'nombres']);
        });

        // Estudiantes de cada curso en cada período (lo que el docente verá en su registro).
        Schema::create('matriculados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_id')->constrained('periodos')->restrictOnDelete();
            $table->foreignId('curso_id')->constrained('cursos')->restrictOnDelete();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->restrictOnDelete();
            $table->string('tipo', 12)->default(TipoMatriculado::REGULAR->value);
            $table->unsignedTinyInteger('ciclo_matricula');
            // false = ya no figura en Matrícula (p. ej. matrícula anulada); se conserva por si tiene notas.
            $table->boolean('vigente')->default(true);
            $table->string('origen', 10)->default(OrigenDato::LOCAL->value);
            $table->timestamp('sincronizado_en')->nullable();
            $table->timestamps();
            $table->unique(['periodo_id', 'curso_id', 'estudiante_id']);
        });

        Schema::create('sincronizaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // null = programada
            $table->string('estado', 10); // ok | error
            $table->json('resumen')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('iniciada_en');
            $table->timestamp('terminada_en')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['sincronizaciones', 'matriculados', 'estudiantes', 'cursos', 'periodos', 'programas'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};

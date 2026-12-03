<?php

use App\Enums\EstadoActa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RF-A14 y RA-06: actas de evaluación (regular, recuperación, rectificatoria).
 * «notas» es una foto fija de lo que se cerró: el acta no cambia aunque cambie el registro auxiliar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->constrained('asignaciones')->restrictOnDelete();
            $table->string('codigo', 40)->unique();
            $table->string('tipo', 15);
            $table->string('estado', 10)->default(EstadoActa::BORRADOR->value);
            $table->json('notas');
            $table->string('motivo', 255)->nullable();       // de la rectificatoria
            $table->string('observacion', 255)->nullable();  // del jefe, si la observó
            $table->foreignId('generada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('revisada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisada_en')->nullable();
            $table->timestamp('enviada_en')->nullable();
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->text('ultimo_error')->nullable();
            $table->json('respuesta')->nullable();
            $table->timestamps();
            $table->index(['estado', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('actas');
    }
};

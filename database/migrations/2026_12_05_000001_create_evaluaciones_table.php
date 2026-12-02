<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RF-A10: criterios o indicadores de evaluación de cada asignación, con su peso en % (RA-02). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->constrained('asignaciones')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->unsignedTinyInteger('peso'); // % entero, 1–100
            $table->unsignedTinyInteger('orden')->default(1);
            $table->date('fecha')->nullable();
            $table->timestamps();
            $table->unique(['asignacion_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones');
    }
};

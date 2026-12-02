<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RF-A06: bloques semanales de cada asignación. Horas como texto «HH:MM» (se comparan igual en SQLite y MySQL). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->constrained('asignaciones')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia'); // 1 = lunes … 6 = sábado
            $table->char('hora_inicio', 5);
            $table->char('hora_fin', 5);
            $table->string('aula', 30);
            $table->timestamps();
            $table->index(['dia', 'aula']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horarios');
    }
};

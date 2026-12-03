<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RF-A15 y RA-04: nota de la evaluación de recuperación (una por estudiante y curso del período). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recuperaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matriculado_id')->unique()->constrained('matriculados')->restrictOnDelete();
            $table->unsignedTinyInteger('nota');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recuperaciones');
    }
};

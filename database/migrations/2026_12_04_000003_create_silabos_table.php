<?php

use App\Enums\EstadoSilabo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** RF-A07: sílabo de cada asignación (PDF privado en storage/app/private/silabos). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('silabos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->unique()->constrained('asignaciones')->cascadeOnDelete();
            $table->string('archivo');               // ruta en el disco «local» (privado)
            $table->string('nombre_original', 150);
            $table->unsignedInteger('tamano');       // bytes
            $table->string('estado', 10)->default(EstadoSilabo::PENDIENTE->value);
            $table->string('observacion', 255)->nullable();
            $table->timestamp('subido_en');
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_en')->nullable();
            $table->timestamps();
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('silabos');
    }
};

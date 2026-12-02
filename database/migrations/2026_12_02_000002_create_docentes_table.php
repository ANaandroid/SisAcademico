<?php

use App\Enums\CondicionDocente;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            // La cuenta de acceso (rol docente). Activo/inactivo se controla con users.estado.
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->char('dni', 8)->unique();
            $table->string('nombres', 80);
            $table->string('apellidos', 80);
            $table->string('especialidad', 120)->nullable();
            $table->string('condicion', 15)->default(CondicionDocente::CONTRATADO->value);
            $table->string('telefono', 15)->nullable();
            $table->timestamps();
            $table->index(['apellidos', 'nombres']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('docentes');
    }
};

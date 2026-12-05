<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 7.5: reintentos con límite. proximo_intento_en = desde cuándo el cron vuelve a probar (espera creciente);
 * detenida_en = el envío automático se detuvo (demasiados intentos o un rechazo que no se arregla reintentando).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actas', function (Blueprint $table) {
            $table->timestamp('proximo_intento_en')->nullable()->after('intentos');
            $table->timestamp('detenida_en')->nullable()->after('proximo_intento_en');
        });
    }

    public function down(): void
    {
        Schema::table('actas', function (Blueprint $table) {
            $table->dropColumn(['proximo_intento_en', 'detenida_en']);
        });
    }
};

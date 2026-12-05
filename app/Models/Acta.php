<?php

namespace App\Models;

use App\Enums\EstadoActa;
use App\Enums\TipoActa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * RF-A14: acta de evaluación. «notas» es la foto del cierre:
 * [{matriculado_id, dni, apellidos, nombres, nota, condicion, inasistencia, recupera}]
 */
class Acta extends Model
{
    protected $fillable = ['asignacion_id', 'codigo', 'tipo', 'estado', 'notas', 'motivo', 'observacion', 'generada_por', 'revisada_por', 'revisada_en', 'enviada_en', 'intentos', 'proximo_intento_en', 'detenida_en', 'ultimo_error', 'respuesta'];

    protected $attributes = ['estado' => 'borrador', 'intentos' => 0];

    protected function casts(): array
    {
        return [
            'tipo' => TipoActa::class, 'estado' => EstadoActa::class, 'notas' => 'array', 'respuesta' => 'array',
            'revisada_en' => 'datetime', 'enviada_en' => 'datetime', 'intentos' => 'integer',
            'proximo_intento_en' => 'datetime', 'detenida_en' => 'datetime',
        ];
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(Asignacion::class);
    }

    public function generador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generada_por');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisada_por');
    }

    /** Solo se envían a Matrícula las actas de períodos y cursos que vienen de allá. */
    public function esEnviable(): bool
    {
        $this->loadMissing('asignacion.periodo', 'asignacion.curso');

        return $this->asignacion->periodo->esDeMatricula() && $this->asignacion->curso->esDeMatricula();
    }

    public function pendienteDeEnvio(): bool
    {
        return $this->estado === EstadoActa::APROBADA && $this->esEnviable();
    }

    /** Fase 7.5: el envío automático se detuvo; solo se envía con el botón «Reintentar envío». */
    public function envioDetenido(): bool
    {
        return $this->pendienteDeEnvio() && $this->detenida_en !== null;
    }
}

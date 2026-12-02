<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RF-A11: nota de un estudiante (matriculado) en una evaluación. */
class Calificacion extends Model
{
    protected $table = 'calificaciones';

    protected $fillable = ['evaluacion_id', 'matriculado_id', 'nota'];

    protected function casts(): array
    {
        return ['nota' => 'integer'];
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(Evaluacion::class);
    }

    public function matriculado(): BelongsTo
    {
        return $this->belongsTo(Matriculado::class);
    }
}

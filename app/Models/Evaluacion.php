<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** RF-A10: un criterio de evaluación con su peso (RA-02). */
class Evaluacion extends Model
{
    protected $table = 'evaluaciones';

    protected $fillable = ['asignacion_id', 'nombre', 'peso', 'orden', 'fecha'];

    protected function casts(): array
    {
        return ['peso' => 'integer', 'orden' => 'integer', 'fecha' => 'date'];
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(Asignacion::class);
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class);
    }
}

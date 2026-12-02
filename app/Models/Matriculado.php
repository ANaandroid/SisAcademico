<?php

namespace App\Models;

use App\Enums\OrigenDato;
use App\Enums\TipoMatriculado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un estudiante en un curso de un período. */
class Matriculado extends Model
{
    protected $fillable = ['periodo_id', 'curso_id', 'estudiante_id', 'tipo', 'ciclo_matricula', 'vigente', 'origen', 'sincronizado_en'];

    protected function casts(): array
    {
        return ['tipo' => TipoMatriculado::class, 'vigente' => 'boolean', 'origen' => OrigenDato::class, 'sincronizado_en' => 'datetime'];
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('vigente', true);
    }
}

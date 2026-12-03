<?php

namespace App\Models;

use App\Enums\EstadoAsignacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** RF-A05: curso + sección que dicta un docente en un período. */
class Asignacion extends Model
{
    protected $table = 'asignaciones';

    protected $fillable = ['periodo_id', 'curso_id', 'docente_id', 'seccion', 'estado'];

    /** Los mismos valores por defecto que la tabla, para que el modelo recién creado los tenga. */
    protected $attributes = ['seccion' => 'A', 'estado' => 'abierta'];

    protected function casts(): array
    {
        return ['estado' => EstadoAsignacion::class];
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class);
    }

    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class)->orderBy('dia')->orderBy('hora_inicio');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(Evaluacion::class)->orderBy('orden')->orderBy('id');
    }

    public function sesiones(): HasMany
    {
        return $this->hasMany(Sesion::class)->orderBy('fecha');
    }

    public function actas(): HasMany
    {
        return $this->hasMany(Acta::class)->latest('id');
    }

    public function silabo(): HasOne
    {
        return $this->hasOne(Silabo::class);
    }

    /** Estudiantes vigentes del curso en el período (por ahora todas las secciones comparten la lista). */
    public function matriculados(): Builder
    {
        return Matriculado::where('periodo_id', $this->periodo_id)->where('curso_id', $this->curso_id)->vigentes();
    }

    /** Lista del curso: matriculados vigentes con su estudiante, por apellidos (registro, asistencia y actas). */
    public function estudiantes(): Collection
    {
        return $this->matriculados()->with('estudiante')
            ->join('estudiantes', 'estudiantes.id', '=', 'matriculados.estudiante_id')
            ->orderBy('estudiantes.apellidos')->orderBy('estudiantes.nombres')->select('matriculados.*')->get();
    }

    /** Agrega «matriculados_count» sin consultas N+1 (listados). */
    public function scopeConMatriculados(Builder $query): Builder
    {
        return $query->addSelect(['matriculados_count' => Matriculado::selectRaw('count(*)')
            ->whereColumn('matriculados.curso_id', 'asignaciones.curso_id')
            ->whereColumn('matriculados.periodo_id', 'asignaciones.periodo_id')
            ->where('vigente', true)]);
    }

    public function estaAbierta(): bool
    {
        return $this->estado === EstadoAsignacion::ABIERTA;
    }

    public function descripcion(): string
    {
        return $this->curso->nombre.' · sección '.$this->seccion;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RF-A06: un bloque semanal (día, hora de inicio y fin, aula) de una asignación. */
class Horario extends Model
{
    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];

    protected $fillable = ['asignacion_id', 'dia', 'hora_inicio', 'hora_fin', 'aula'];

    protected function casts(): array
    {
        return ['dia' => 'integer'];
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(Asignacion::class);
    }

    public function nombreDia(): string
    {
        return self::DIAS[$this->dia];
    }

    public function minutos(): int
    {
        return self::aMinutos($this->hora_fin) - self::aMinutos($this->hora_inicio);
    }

    public function texto(): string
    {
        return "{$this->nombreDia()} {$this->hora_inicio}–{$this->hora_fin} ({$this->aula})";
    }

    public static function aMinutos(string $hora): int
    {
        [$h, $m] = array_map('intval', explode(':', $hora));

        return $h * 60 + $m;
    }

    /** Bloques del mismo día que se cruzan con [inicio, fin): los que solo se tocan (10:00–11:00 y 11:00–12:00) no cruzan. */
    public function scopeQueCruzan(Builder $query, int $dia, string $inicio, string $fin): Builder
    {
        return $query->where('dia', $dia)->where('hora_inicio', '<', $fin)->where('hora_fin', '>', $inicio);
    }

    /** Bloques de asignaciones del período. */
    public function scopeDelPeriodo(Builder $query, int $periodoId): Builder
    {
        return $query->whereHas('asignacion', fn ($q) => $q->where('periodo_id', $periodoId));
    }
}

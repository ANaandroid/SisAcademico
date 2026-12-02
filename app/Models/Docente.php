<?php

namespace App\Models;

use App\Enums\CondicionDocente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Docente extends Model
{
    protected $fillable = ['user_id', 'dni', 'nombres', 'apellidos', 'especialidad', 'condicion', 'telefono'];

    protected function casts(): array
    {
        return ['condicion' => CondicionDocente::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    public function nombreCompleto(): string
    {
        return $this->apellidos.', '.$this->nombres;
    }

    /** Docentes con la cuenta activa (RA-08: solo a ellos se les asignan cursos). */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->whereHas('user', fn ($q) => $q->where('estado', true));
    }
}

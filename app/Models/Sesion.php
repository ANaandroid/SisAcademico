<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** RF-A12: una clase dictada (fecha y tema) con la asistencia de los estudiantes. */
class Sesion extends Model
{
    protected $table = 'sesiones';

    protected $fillable = ['asignacion_id', 'fecha', 'tema'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(Asignacion::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencia::class);
    }
}

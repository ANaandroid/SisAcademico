<?php

namespace App\Models;

use App\Enums\EstadoAsistencia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencia extends Model
{
    protected $fillable = ['sesion_id', 'matriculado_id', 'estado'];

    protected function casts(): array
    {
        return ['estado' => EstadoAsistencia::class];
    }

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(Sesion::class);
    }

    public function matriculado(): BelongsTo
    {
        return $this->belongsTo(Matriculado::class);
    }
}

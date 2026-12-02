<?php

namespace App\Models;

use App\Enums\EstadoEstudiante;
use App\Models\Concerns\EsReplica;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Solo los datos que necesita el docente (sin correo ni teléfono, Ley 29733). */
class Estudiante extends Model
{
    use EsReplica;

    protected $fillable = ['dni', 'nombres', 'apellidos', 'programa_id', 'ciclo_actual', 'estado', 'ref_id', 'origen', 'sincronizado_en'];

    protected function casts(): array
    {
        return ['estado' => EstadoEstudiante::class];
    }

    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class);
    }

    public function matriculados(): HasMany
    {
        return $this->hasMany(Matriculado::class);
    }

    public function nombreCompleto(): string
    {
        return $this->apellidos.', '.$this->nombres;
    }
}

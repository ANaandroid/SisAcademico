<?php

namespace App\Models;

use App\Models\Concerns\EsReplica;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Unidad didáctica del plan de estudios. */
class Curso extends Model
{
    use EsReplica;

    protected $fillable = ['programa_id', 'nombre', 'ciclo', 'creditos', 'horas', 'activo', 'ref_id', 'origen', 'sincronizado_en'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class);
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    public function matriculados(): HasMany
    {
        return $this->hasMany(Matriculado::class);
    }
}

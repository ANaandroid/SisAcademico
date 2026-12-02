<?php

namespace App\Models;

use App\Models\Concerns\EsReplica;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programa extends Model
{
    use EsReplica;

    protected $fillable = ['nombre', 'duracion_ciclos', 'activo', 'ref_id', 'origen', 'sincronizado_en'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }

    public function estudiantes(): HasMany
    {
        return $this->hasMany(Estudiante::class);
    }
}

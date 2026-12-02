<?php

namespace App\Models;

use App\Enums\EstadoPeriodo;
use App\Models\Concerns\EsReplica;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Periodo extends Model
{
    use EsReplica;

    protected $fillable = ['nombre', 'fecha_inicio', 'fecha_fin', 'estado', 'ref_id', 'origen', 'sincronizado_en'];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date', 'fecha_fin' => 'date', 'estado' => EstadoPeriodo::class];
    }

    public function asignaciones(): HasMany
    {
        return $this->hasMany(Asignacion::class);
    }

    public function matriculados(): HasMany
    {
        return $this->hasMany(Matriculado::class);
    }

    public function estaActivo(): bool
    {
        return $this->estado === EstadoPeriodo::ACTIVO;
    }

    public function scopeActivo(Builder $query): Builder
    {
        return $query->where('estado', EstadoPeriodo::ACTIVO->value);
    }
}

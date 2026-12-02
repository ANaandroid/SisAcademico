<?php

namespace App\Models\Concerns;

use App\Enums\OrigenDato;
use Illuminate\Database\Eloquent\Builder;

/** Registros que llegan del Sistema de Matrículas: aquí solo se leen; los locales sí se editan. */
trait EsReplica
{
    public function initializeEsReplica(): void
    {
        $this->mergeCasts(['origen' => OrigenDato::class, 'sincronizado_en' => 'datetime']);
    }

    public function esDeMatricula(): bool
    {
        return $this->origen === OrigenDato::MATRICULA;
    }

    public function scopeLocales(Builder $query): Builder
    {
        return $query->where('origen', OrigenDato::LOCAL->value);
    }
}

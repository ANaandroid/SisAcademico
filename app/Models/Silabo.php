<?php

namespace App\Models;

use App\Enums\EstadoSilabo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** RF-A07: sílabo en PDF de una asignación; el jefe lo aprueba u observa. */
class Silabo extends Model
{
    protected $fillable = ['asignacion_id', 'archivo', 'nombre_original', 'tamano', 'estado', 'observacion', 'subido_en', 'revisado_por', 'revisado_en'];

    protected function casts(): array
    {
        return ['estado' => EstadoSilabo::class, 'subido_en' => 'datetime', 'revisado_en' => 'datetime', 'tamano' => 'integer'];
    }

    public function asignacion(): BelongsTo
    {
        return $this->belongsTo(Asignacion::class);
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }

    public function tamanoLegible(): string
    {
        return $this->tamano >= 1048576 ? number_format($this->tamano / 1048576, 1, ',', '').' MB' : max(1, (int) round($this->tamano / 1024)).' KB';
    }
}

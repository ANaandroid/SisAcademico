<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recuperacion extends Model
{
    protected $table = 'recuperaciones';

    protected $fillable = ['matriculado_id', 'nota'];

    protected function casts(): array
    {
        return ['nota' => 'integer'];
    }

    public function matriculado(): BelongsTo
    {
        return $this->belongsTo(Matriculado::class);
    }
}

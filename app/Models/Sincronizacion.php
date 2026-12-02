<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sincronizacion extends Model
{
    public $timestamps = false;

    protected $table = 'sincronizaciones';

    protected $fillable = ['user_id', 'estado', 'resumen', 'error', 'iniciada_en', 'terminada_en'];

    protected function casts(): array
    {
        return ['resumen' => 'array', 'iniciada_en' => 'datetime', 'terminada_en' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'auditoria';

    protected $fillable = ['user_id', 'accion', 'entidad', 'entidad_id', 'detalle'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

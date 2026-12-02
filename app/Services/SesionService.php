<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Cierre de sesiones de un usuario (cambio de contraseña, desactivación). */
class SesionService
{
    /** Cierra las sesiones guardadas en la base de datos, salvo la indicada, e invalida «Recordarme». */
    public function cerrar(User $usuario, ?string $excepto = null): void
    {
        $usuario->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') !== 'database') {
            return;
        }
        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $usuario->id)
            ->when($excepto, fn ($q, $id) => $q->where('id', '!=', $id))
            ->delete();
    }
}

<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\User;

/** RA-05: el docente solo ve y edita sus asignaciones; la Unidad Académica las ve sin editarlas. */
class AsignacionPolicy
{
    public function ver(User $usuario, Asignacion $asignacion): bool
    {
        return $usuario->tieneRol(Rol::ADMIN, Rol::JEFE_ACADEMICO) || $this->esSuya($usuario, $asignacion);
    }

    /** Evaluaciones, notas y asistencia: solo el docente, con la asignación abierta y el período activo. */
    public function editar(User $usuario, Asignacion $asignacion): bool
    {
        return $this->esSuya($usuario, $asignacion) && $asignacion->estaAbierta() && $asignacion->periodo->estaActivo();
    }

    /** RA-04: la recuperación la registra el docente del curso (el servicio revisa el resto). */
    public function recuperar(User $usuario, Asignacion $asignacion): bool
    {
        return $this->esSuya($usuario, $asignacion) && $asignacion->periodo->estaActivo();
    }

    private function esSuya(User $usuario, Asignacion $asignacion): bool
    {
        return $usuario->tieneRol(Rol::DOCENTE) && $usuario->docente !== null && $asignacion->docente_id === $usuario->docente->id;
    }
}

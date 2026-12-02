<?php

namespace App\Services;

use App\Enums\Rol;
use App\Mail\Aviso;
use App\Models\Docente;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/** RF-A02: registro de docentes. Cada docente tiene su cuenta (rol docente) y crea su propia contraseña. */
class DocenteService
{
    public function __construct(private AuditoriaService $auditoria, private SesionService $sesiones) {}

    /** @param array<string, mixed> $datos validados por DocenteRequest */
    public function registrar(array $datos): Docente
    {
        $docente = DB::transaction(function () use ($datos) {
            $usuario = User::create([
                'name' => $datos['nombres'].' '.$datos['apellidos'],
                'email' => $datos['email'],
                'password' => Str::password(32), // nadie la conoce: el docente crea la suya con el enlace
                'role' => Rol::DOCENTE,
                'estado' => true,
            ]);
            $docente = $usuario->docente()->create(collect($datos)->except('email')->all());
            $this->auditoria->registrar('crear_docente', $docente, $docente->dni.' · '.$usuario->email);

            return $docente;
        });

        $this->enviarEnlace($docente);

        return $docente;
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Docente $docente, array $datos): void
    {
        DB::transaction(function () use ($docente, $datos) {
            $docente->update(collect($datos)->except('email')->all());
            $this->auditoria->registrarCambios('actualizar_docente', $docente);

            $usuario = $docente->user;
            $usuario->update(['name' => $docente->nombres.' '.$docente->apellidos, 'email' => $datos['email']]);
            $this->auditoria->registrarCambios('actualizar_usuario', $usuario);
        });
    }

    public function cambiarEstado(Docente $docente, bool $activo): void
    {
        $usuario = $docente->user;
        $usuario->update(['estado' => $activo]);
        if (! $activo) {
            $this->sesiones->cerrar($usuario);
        }
        $this->auditoria->registrar($activo ? 'activar_docente' : 'desactivar_docente', $docente, $docente->dni);
    }

    /** Correo con el enlace para crear (o volver a crear) la contraseña. Si el correo falla, el registro se mantiene. */
    public function enviarEnlace(Docente $docente): bool
    {
        $usuario = $docente->user;
        try {
            $token = Password::broker()->createToken($usuario);
            NotificacionService::enviar($usuario->email, new Aviso(
                'Su cuenta de docente',
                $docente->nombres,
                [
                    'La Unidad Académica registró su cuenta en el Sistema Académico del '.config('academico.institucion').'.',
                    'Con ella verá sus cursos asignados, subirá su sílabo y registrará la asistencia y las notas.',
                    'Para empezar, cree su contraseña. El enlace vence en '.config('auth.passwords.users.expire').' minutos; si vence, use «¿Olvidaste tu contraseña?».',
                ],
                route('password.reset', ['token' => $token, 'email' => $usuario->email]),
                'Crear mi contraseña',
            ));
            $this->auditoria->registrar('enviar_enlace_docente', $docente, $usuario->email);

            return true;
        } catch (Throwable $e) {
            Log::error('No se pudo enviar el enlace al docente', ['docente' => $docente->id, 'error' => $e->getMessage()]);

            return false;
        }
    }
}

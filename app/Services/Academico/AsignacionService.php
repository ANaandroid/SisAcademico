<?php

namespace App\Services\Academico;

use App\Exceptions\ReglaNegocioException;
use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Periodo;
use App\Services\AuditoriaService;

/** RF-A05: asignar cursos a los docentes (RA-07 carga horaria, RA-08 período y docente activos). */
class AsignacionService
{
    public function __construct(private AuditoriaService $auditoria, private HorarioService $horarios) {}

    public function asignar(Periodo $periodo, Curso $curso, Docente $docente, string $seccion = 'A'): Asignacion
    {
        $this->validarPeriodo($periodo);
        if (! $curso->activo) {
            throw new ReglaNegocioException("El curso «{$curso->nombre}» está inactivo.");
        }
        $this->validarDocente($docente, $periodo, $curso);
        $ocupada = Asignacion::with('docente')->where(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'seccion' => $seccion])->first();
        if ($ocupada) {
            throw new ReglaNegocioException("La sección {$seccion} de «{$curso->nombre}» ya la dicta {$ocupada->docente->nombreCompleto()}. Cambie el docente desde la lista o use otra sección.");
        }

        $asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $docente->id, 'seccion' => $seccion]);
        $this->auditoria->registrar('asignar_curso', $asignacion, "{$periodo->nombre}: {$curso->nombre} ({$seccion}) → {$docente->nombreCompleto()}");

        return $asignacion;
    }

    /** Cambiar de docente o de sección mientras la asignación siga abierta. */
    public function actualizar(Asignacion $asignacion, Docente $docente, string $seccion): Asignacion
    {
        $asignacion->loadMissing(['periodo', 'curso', 'docente']);
        $this->validarEditable($asignacion);
        if ($docente->isNot($asignacion->docente)) {
            $this->validarDocente($docente, $asignacion->periodo, $asignacion->curso);
            $this->horarios->validarCambioDocente($asignacion->loadMissing('horarios'), $docente);
        }
        $repetida = Asignacion::where(['periodo_id' => $asignacion->periodo_id, 'curso_id' => $asignacion->curso_id, 'seccion' => $seccion])
            ->whereKeyNot($asignacion->id)->exists();
        if ($repetida) {
            throw new ReglaNegocioException("La sección {$seccion} de este curso ya está asignada.");
        }

        $asignacion->update(['docente_id' => $docente->id, 'seccion' => $seccion]);
        $this->auditoria->registrarCambios('actualizar_asignacion', $asignacion);

        return $asignacion;
    }

    public function eliminar(Asignacion $asignacion): void
    {
        $asignacion->loadMissing(['periodo', 'curso', 'docente']);
        $this->validarEditable($asignacion);
        $asignacion->delete();
        $this->auditoria->registrar('eliminar_asignacion', 'Asignacion', "{$asignacion->periodo->nombre}: {$asignacion->descripcion()} ({$asignacion->docente->nombreCompleto()})");
    }

    /** Horas semanales que ya tiene el docente en el período (suma de las horas de sus cursos). */
    public function carga(Docente $docente, Periodo $periodo): int
    {
        return (int) Asignacion::join('cursos', 'cursos.id', '=', 'asignaciones.curso_id')
            ->where('asignaciones.docente_id', $docente->id)->where('asignaciones.periodo_id', $periodo->id)
            ->sum('cursos.horas');
    }

    /** @return array<int, int> docente_id => horas en el período */
    public function cargas(Periodo $periodo): array
    {
        return Asignacion::join('cursos', 'cursos.id', '=', 'asignaciones.curso_id')
            ->where('asignaciones.periodo_id', $periodo->id)
            ->groupBy('asignaciones.docente_id')
            ->selectRaw('asignaciones.docente_id, sum(cursos.horas) as horas')
            ->pluck('horas', 'docente_id')->map(fn ($h) => (int) $h)->all();
    }

    private function validarPeriodo(Periodo $periodo): void
    {
        if (! $periodo->estaActivo()) {
            throw new ReglaNegocioException("Solo se asignan cursos del período activo; {$periodo->nombre} está {$periodo->estado->label()}.");
        }
    }

    private function validarEditable(Asignacion $asignacion): void
    {
        $this->validarPeriodo($asignacion->periodo);
        if (! $asignacion->estaAbierta()) {
            throw new ReglaNegocioException("No se puede modificar: la asignación está en estado «{$asignacion->estado->label()}».");
        }
    }

    private function validarDocente(Docente $docente, Periodo $periodo, Curso $curso): void
    {
        $docente->loadMissing('user');
        if (! $docente->user->estado) {
            throw new ReglaNegocioException("{$docente->nombreCompleto()} está inactivo: no se le pueden asignar cursos.");
        }
        $maximo = (int) config('academico.reglas.carga_horaria_maxima');
        $total = $this->carga($docente, $periodo) + $curso->horas;
        if ($total > $maximo) {
            throw new ReglaNegocioException("Con este curso {$docente->nombreCompleto()} tendría {$total} h semanales; el máximo es {$maximo} h.");
        }
    }
}

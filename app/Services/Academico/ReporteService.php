<?php

namespace App\Services\Academico;

use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use Illuminate\Support\Collection;

/** RF-A17: reportes de la Unidad Académica (consolidado de notas, carga docente y asistencia). */
class ReporteService
{
    public function __construct(
        private ActaService $actas,
        private CalculoNotasService $calculo,
        private AsistenciaService $asistencia,
        private AsignacionService $asignaciones,
    ) {}

    /**
     * Consolidado de notas de un programa y ciclo: estudiantes × cursos. Si el curso ya tiene acta aprobada
     * o enviada se usa la nota vigente (oficial); si no, la calculada del registro (provisional).
     *
     * @return array{cursos: Collection<int, Curso>, filas: list<array<string, mixed>>, oficiales: array<int, bool>, resumen: array<string, int>}
     */
    public function consolidado(Periodo $periodo, Programa $programa, int $ciclo): array
    {
        $aprobatoria = (int) config('academico.reglas.nota_aprobatoria');
        $cursos = Curso::where('programa_id', $programa->id)->where('ciclo', $ciclo)->orderBy('nombre')->get();
        $asignaciones = Asignacion::with('evaluaciones')->where('periodo_id', $periodo->id)->whereIn('curso_id', $cursos->pluck('id'))->orderBy('seccion')->get()->groupBy('curso_id');

        // notas[matriculado_id] = nota; oficiales[curso_id] = true si sale de actas.
        $notas = [];
        $oficiales = [];
        foreach ($asignaciones as $cursoId => $delCurso) {
            foreach ($delCurso as $asignacion) {
                $vigentes = $this->actas->vigentes($asignacion);
                if ($vigentes !== []) {
                    $oficiales[$cursoId] = true;
                    foreach ($vigentes as $id => $fila) {
                        $notas[$id] = (int) $fila['nota'];
                    }

                    continue;
                }
                $oficiales[$cursoId] ??= false;
                foreach ($this->calculo->calcular($asignacion) as $id => $resultado) {
                    $notas[$id] ??= $resultado->notaFinal;
                }
            }
        }

        $matriculados = Matriculado::with('estudiante')->vigentes()->where('periodo_id', $periodo->id)->whereIn('curso_id', $cursos->pluck('id'))->get();
        $filas = $matriculados->groupBy('estudiante_id')->map(function (Collection $deEstudiante) use ($notas, $aprobatoria) {
            $estudiante = $deEstudiante->first()->estudiante;
            $porCurso = $deEstudiante->mapWithKeys(fn ($m) => [$m->curso_id => $notas[$m->id] ?? null])->all();
            $con = array_filter($porCurso, fn ($n) => $n !== null);

            return [
                'dni' => $estudiante->dni,
                'estudiante' => $estudiante->apellidos.', '.$estudiante->nombres,
                'notas' => $porCurso,
                'promedio' => $con === [] ? null : round(array_sum($con) / count($con), 2),
                'desaprobados' => count(array_filter($con, fn ($n) => $n < $aprobatoria)),
            ];
        })->sortBy('estudiante')->values()->all();

        return [
            'cursos' => $cursos,
            'filas' => $filas,
            'oficiales' => $oficiales,
            'resumen' => [
                'estudiantes' => count($filas),
                'con_desaprobados' => count(array_filter($filas, fn ($f) => $f['desaprobados'] > 0)),
                'cursos_sin_docente' => $cursos->filter(fn ($c) => ! $asignaciones->has($c->id) && $matriculados->contains('curso_id', $c->id))->count(),
            ],
        ];
    }

    /**
     * Carga docente del período: cursos, horas del plan y horas programadas en el horario (RA-07).
     *
     * @return list<array<string, mixed>>
     */
    public function cargaDocente(Periodo $periodo): array
    {
        $maxima = (int) config('academico.reglas.carga_horaria_maxima');
        $asignaciones = Asignacion::with(['curso.programa', 'horarios'])->where('periodo_id', $periodo->id)->get()->groupBy('docente_id');
        $docentes = Docente::where(fn ($q) => $q->activos()->orWhereIn('id', $asignaciones->keys()))->orderBy('apellidos')->orderBy('nombres')->get();

        return $docentes->map(function (Docente $d) use ($asignaciones, $maxima) {
            $suyas = $asignaciones->get($d->id, collect())->sortBy(fn ($a) => $a->curso->nombre);
            $horas = (int) $suyas->sum(fn ($a) => $a->curso->horas);

            return [
                'docente' => $d,
                'cursos' => $suyas->map(fn ($a) => ['nombre' => $a->curso->nombre, 'seccion' => $a->seccion, 'programa' => $a->curso->programa->nombre, 'ciclo' => $a->curso->ciclo, 'horas' => (int) $a->curso->horas, 'estado' => $a->estado])->values()->all(),
                'horas' => $horas,
                'horas_horario' => round($suyas->sum(fn ($a) => $a->horarios->sum(fn ($h) => $h->minutos())) / 60, 1),
                'estudiantes' => (int) $suyas->sum(fn ($a) => $a->matriculados()->count()),
                'excede' => $horas > $maxima,
            ];
        })->all();
    }

    /**
     * Asistencia del período por curso (resumen) y por estudiante (detalle para el CSV).
     *
     * @return list<array<string, mixed>>
     */
    public function asistencia(Periodo $periodo, ?int $programaId = null): array
    {
        return Asignacion::with(['curso.programa', 'docente'])->withCount('sesiones')->where('periodo_id', $periodo->id)
            ->when($programaId, fn ($q) => $q->whereHas('curso', fn ($c) => $c->where('programa_id', $programaId)))
            ->get()->sortBy(fn ($a) => [$a->curso->programa->nombre, $a->curso->ciclo, $a->curso->nombre, $a->seccion])
            ->map(function (Asignacion $a) {
                $resumen = $this->asistencia->resumen($a);
                $estudiantes = $a->estudiantes();
                $conSesiones = array_filter($resumen, fn ($r) => $r['sesiones'] > 0);

                return [
                    'asignacion' => $a,
                    'sesiones' => $a->sesiones_count,
                    'estudiantes' => $estudiantes->count(),
                    'asistencia' => $conSesiones === [] ? null : round(100 - array_sum(array_column($conSesiones, 'porcentaje')) / count($conSesiones), 1),
                    'riesgo' => count(array_filter($resumen, fn ($r) => ! $r['dpi'] && $r['porcentaje'] >= (float) config('academico.reglas.inasistencia_maxima') * 2 / 3)),
                    'dpi' => count(array_filter($resumen, fn ($r) => $r['dpi'])),
                    'detalle' => $estudiantes->map(fn ($m) => ['dni' => $m->estudiante->dni, 'estudiante' => $m->estudiante->apellidos.', '.$m->estudiante->nombres] + $resumen[$m->id])->all(),
                ];
            })->values()->all();
    }
}

<?php

namespace App\Services\Academico;

use App\Exceptions\ReglaNegocioException;
use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\Horario;
use App\Services\AuditoriaService;

/** RF-A06 y RA-07: sin cruces del docente ni del aula, sin pasar las horas del curso ni la carga máxima del docente. */
class HorarioService
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function agregar(Asignacion $asignacion, int $dia, string $inicio, string $fin, string $aula): Horario
    {
        $asignacion->loadMissing(['periodo', 'curso', 'docente', 'horarios']);
        $this->validarEditable($asignacion);
        $aula = self::normalizarAula($aula);
        $minutos = Horario::aMinutos($fin) - Horario::aMinutos($inicio);

        if ($cruce = $this->cruceDocente($asignacion->docente, $asignacion->periodo_id, $dia, $inicio, $fin)) {
            throw new ReglaNegocioException("Cruce de horario del docente: ya dicta {$cruce->asignacion->curso->nombre} ({$cruce->texto()}).");
        }
        $cruceAula = Horario::with('asignacion.curso')->delPeriodo($asignacion->periodo_id)->where('aula', $aula)->queCruzan($dia, $inicio, $fin)->first();
        if ($cruceAula) {
            throw new ReglaNegocioException("El aula {$aula} está ocupada: {$cruceAula->asignacion->curso->nombre} (sección {$cruceAula->asignacion->seccion}, {$cruceAula->texto()}).");
        }

        // Horas del curso: si el plan de estudios las indica, el horario no las supera.
        $delCurso = $asignacion->horarios->sum(fn (Horario $h) => $h->minutos()) + $minutos;
        if ($asignacion->curso->horas > 0 && $delCurso > $asignacion->curso->horas * 60) {
            throw new ReglaNegocioException("El curso tiene {$asignacion->curso->horas} h semanales; con este bloque el horario sumaría ".self::horas($delCurso).' h.');
        }
        // RA-07: carga horaria semanal del docente en el período.
        $maximo = (int) config('academico.reglas.carga_horaria_maxima');
        $carga = $this->minutosDocente($asignacion->docente, $asignacion->periodo_id) + $minutos;
        if ($carga > $maximo * 60) {
            throw new ReglaNegocioException("{$asignacion->docente->nombreCompleto()} tendría ".self::horas($carga)." h de clase por semana; el máximo es {$maximo} h.");
        }

        $horario = $asignacion->horarios()->create(['dia' => $dia, 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'aula' => $aula]);
        $this->auditoria->registrar('agregar_horario', $asignacion, "{$asignacion->descripcion()}: {$horario->texto()}");

        return $horario;
    }

    public function eliminar(Horario $horario): void
    {
        $asignacion = $horario->asignacion->loadMissing(['periodo', 'curso']);
        $this->validarEditable($asignacion);
        $horario->delete();
        $this->auditoria->registrar('quitar_horario', $asignacion, "{$asignacion->descripcion()}: {$horario->texto()}");
    }

    /** Primer bloque del docente en el período que se cruza (sin contar la asignación indicada). */
    public function cruceDocente(Docente $docente, int $periodoId, int $dia, string $inicio, string $fin, ?int $excepto = null): ?Horario
    {
        return Horario::with('asignacion.curso')
            ->whereHas('asignacion', fn ($q) => $q->where('periodo_id', $periodoId)->where('docente_id', $docente->id)->when($excepto, fn ($q) => $q->whereKeyNot($excepto)))
            ->queCruzan($dia, $inicio, $fin)->first();
    }

    /** Al cambiar el docente de una asignación con horario: el nuevo no debe tener cruces. */
    public function validarCambioDocente(Asignacion $asignacion, Docente $nuevo): void
    {
        foreach ($asignacion->horarios as $bloque) {
            if ($cruce = $this->cruceDocente($nuevo, $asignacion->periodo_id, $bloque->dia, $bloque->hora_inicio, $bloque->hora_fin, $asignacion->id)) {
                throw new ReglaNegocioException("{$nuevo->nombreCompleto()} tiene cruce de horario: el {$bloque->nombreDia()} dicta {$cruce->asignacion->curso->nombre} ({$cruce->hora_inicio}–{$cruce->hora_fin}).");
            }
        }
    }

    public function minutosDocente(Docente $docente, int $periodoId): int
    {
        return Horario::whereHas('asignacion', fn ($q) => $q->where('periodo_id', $periodoId)->where('docente_id', $docente->id))
            ->get(['hora_inicio', 'hora_fin'])->sum(fn (Horario $h) => $h->minutos());
    }

    public static function normalizarAula(string $aula): string
    {
        return mb_strtoupper(preg_replace('/\s+/', ' ', trim($aula)));
    }

    public static function horas(int $minutos): string
    {
        return rtrim(rtrim(number_format($minutos / 60, 2, ',', ''), '0'), ',');
    }

    private function validarEditable(Asignacion $asignacion): void
    {
        if (! $asignacion->periodo->estaActivo() || ! $asignacion->estaAbierta()) {
            throw new ReglaNegocioException('El horario solo se modifica en asignaciones abiertas del período activo.');
        }
    }
}

<?php

namespace App\Services\Academico;

use App\Enums\EstadoAsignacion;
use App\Enums\EstadoSilabo;
use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Periodo;
use Illuminate\Support\Collection;

/** RF-A08: avance del período para la Unidad Académica (asignación, horarios, sílabos y notas). */
class AvanceService
{
    /**
     * @return array{asignaciones: Collection, sinDocente: Collection, totales: array<string, int>, docentes: Collection}
     */
    public function resumen(Periodo $periodo): array
    {
        $asignaciones = Asignacion::with(['curso.programa', 'docente', 'silabo'])->withCount('horarios')
            ->where('periodo_id', $periodo->id)->get();

        // Cursos con estudiantes vigentes en el período y sin ninguna sección asignada.
        $sinDocente = Curso::with('programa')
            ->whereHas('matriculados', fn ($q) => $q->where('periodo_id', $periodo->id)->vigentes())
            ->whereDoesntHave('asignaciones', fn ($q) => $q->where('periodo_id', $periodo->id))
            ->withCount(['matriculados' => fn ($q) => $q->where('periodo_id', $periodo->id)->vigentes()])
            ->orderBy('programa_id')->orderBy('ciclo')->orderBy('nombre')->get();

        $silabo = fn (?EstadoSilabo $e) => $asignaciones->filter(fn (Asignacion $a) => $a->silabo?->estado === $e)->count();
        $totales = [
            'asignaciones' => $asignaciones->count(),
            'cursos_con_docente' => $asignaciones->pluck('curso_id')->unique()->count(),
            'sin_docente' => $sinDocente->count(),
            'sin_horario' => $asignaciones->where('horarios_count', 0)->count(),
            'silabo_sin' => $silabo(null),
            'silabo_pendiente' => $silabo(EstadoSilabo::PENDIENTE),
            'silabo_observado' => $silabo(EstadoSilabo::OBSERVADO),
            'silabo_aprobado' => $silabo(EstadoSilabo::APROBADO),
            'notas_abiertas' => $asignaciones->where('estado', EstadoAsignacion::ABIERTA)->count(),
            'notas_cerradas' => $asignaciones->where('estado', '!=', EstadoAsignacion::ABIERTA)->count(),
            'enviadas' => $asignaciones->where('estado', EstadoAsignacion::ENVIADA)->count(),
        ];

        // Por docente: cuántos cursos, horas, sílabos aprobados y notas cerradas.
        $docentes = $asignaciones->groupBy('docente_id')->map(fn (Collection $grupo) => [
            'docente' => $grupo->first()->docente,
            'cursos' => $grupo->count(),
            'horas' => $grupo->sum(fn (Asignacion $a) => $a->curso->horas),
            'sin_horario' => $grupo->where('horarios_count', 0)->count(),
            'silabos' => $grupo->filter(fn (Asignacion $a) => $a->silabo?->estado === EstadoSilabo::APROBADO)->count(),
            'cerradas' => $grupo->where('estado', '!=', EstadoAsignacion::ABIERTA)->count(),
        ])->sortBy(fn ($d) => $d['docente']->nombreCompleto())->values();

        return compact('asignaciones', 'sinDocente', 'totales', 'docentes');
    }

    /** Porcentaje entero (0 si no hay base). */
    public static function porcentaje(int $parte, int $total): int
    {
        return $total > 0 ? (int) round($parte * 100 / $total) : 0;
    }
}

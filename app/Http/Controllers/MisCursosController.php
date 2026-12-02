<?php

namespace App\Http\Controllers;

use App\Models\Asignacion;
use App\Models\Periodo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A09: «Mis cursos» del docente (RA-05) y la ficha de cada curso. */
class MisCursosController extends Controller
{
    public function index(Request $request): View
    {
        $docente = $request->user()->docente;
        $periodos = Periodo::whereHas('asignaciones', fn ($q) => $q->where('docente_id', $docente?->id ?? 0))->orderByDesc('fecha_inicio')->get();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->first(fn ($p) => $p->estaActivo()) ?? $periodos->first();

        $asignaciones = $periodo
            ? Asignacion::query()->select('asignaciones.*')->conMatriculados()
                ->with(['curso.programa', 'horarios', 'silabo', 'periodo'])
                ->where('asignaciones.periodo_id', $periodo->id)->where('docente_id', $docente->id)
                ->join('cursos', 'cursos.id', '=', 'asignaciones.curso_id')
                ->orderBy('cursos.ciclo')->orderBy('cursos.nombre')->orderBy('asignaciones.seccion')->get()
            : collect();

        return view('mis-cursos.index', compact('periodos', 'periodo', 'asignaciones'));
    }

    public function show(Asignacion $asignacion): View
    {
        $this->authorize('ver', $asignacion);
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios', 'silabo']);

        return view('mis-cursos.show', ['asignacion' => $asignacion, 'estudiantes' => $asignacion->estudiantes()]);
    }
}

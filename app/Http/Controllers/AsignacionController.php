<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\AsignacionRequest;
use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Services\Academico\AsignacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A05: asignación de cursos a docentes (período → programa → ciclo → curso → docente + sección). */
class AsignacionController extends Controller
{
    public function __construct(private AsignacionService $servicio) {}

    public function index(Request $request): View
    {
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->first(fn ($p) => $p->estaActivo()) ?? $periodos->first();
        $programaId = $request->integer('programa_id') ?: null;
        $docenteId = $request->integer('docente_id') ?: null;

        $asignaciones = $periodo
            ? Asignacion::query()->select('asignaciones.*')->conMatriculados()
                ->with(['curso.programa', 'docente'])
                ->where('asignaciones.periodo_id', $periodo->id)
                ->when($programaId, fn ($q) => $q->whereHas('curso', fn ($c) => $c->where('programa_id', $programaId)))
                ->when($docenteId, fn ($q) => $q->where('docente_id', $docenteId))
                ->join('cursos', 'cursos.id', '=', 'asignaciones.curso_id')
                ->orderBy('cursos.programa_id')->orderBy('cursos.ciclo')->orderBy('cursos.nombre')->orderBy('asignaciones.seccion')
                ->paginate(25)->withQueryString()
            : null;

        // Cursos con estudiantes en el período que todavía no tienen docente (se completa en el panel «Avance»).
        $sinDocente = $periodo
            ? Matriculado::where('periodo_id', $periodo->id)->vigentes()
                ->whereNotIn('curso_id', Asignacion::where('periodo_id', $periodo->id)->select('curso_id'))
                ->distinct()->count('curso_id')
            : 0;

        return view('asignaciones.index', [
            'periodos' => $periodos, 'periodo' => $periodo, 'asignaciones' => $asignaciones, 'sinDocente' => $sinDocente,
            'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id'), 'programaId' => $programaId,
            'docentes' => Docente::orderBy('apellidos')->orderBy('nombres')->get()->mapWithKeys(fn ($d) => [$d->id => $d->nombreCompleto()]), 'docenteId' => $docenteId,
        ]);
    }

    /** Paso 1 (GET): programa y ciclo. Paso 2: curso, docente y sección. */
    public function create(Request $request): View
    {
        $periodo = Periodo::activo()->first();
        $programa = Programa::find($request->integer('programa_id'));
        $ciclo = $request->integer('ciclo') ?: null;

        $cursos = $periodo && $programa && $ciclo
            ? Curso::where('programa_id', $programa->id)->where('ciclo', $ciclo)->where('activo', true)
                ->with(['asignaciones' => fn ($q) => $q->where('periodo_id', $periodo->id)->with('docente')->orderBy('seccion')])
                ->withCount(['matriculados' => fn ($q) => $q->where('periodo_id', $periodo->id)->vigentes()])
                ->orderBy('nombre')->get()
            : collect();
        $cargas = $periodo ? $this->servicio->cargas($periodo) : [];

        return view('asignaciones.create', [
            'periodo' => $periodo, 'programa' => $programa, 'ciclo' => $ciclo, 'cursos' => $cursos, 'cursoId' => $request->integer('curso_id') ?: null,
            'programas' => Programa::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'duracion_ciclos']),
            'docentes' => Docente::activos()->orderBy('apellidos')->orderBy('nombres')->get(),
            'cargas' => $cargas, 'maximo' => (int) config('academico.reglas.carga_horaria_maxima'), 'secciones' => AsignacionRequest::SECCIONES,
        ]);
    }

    public function store(AsignacionRequest $request): RedirectResponse
    {
        $periodo = Periodo::activo()->first();
        $curso = Curso::findOrFail($request->integer('curso_id'));
        if (! $periodo) {
            return back()->withInput()->with('error', 'No hay un período activo: active uno o sincronice con el Sistema de Matrículas.');
        }

        try {
            $asignacion = $this->servicio->asignar($periodo, $curso, Docente::findOrFail($request->integer('docente_id')), $request->input('seccion'));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Vuelve al mismo programa y ciclo para seguir asignando.
        return redirect()->route('asignaciones.create', ['programa_id' => $curso->programa_id, 'ciclo' => $curso->ciclo])
            ->with('success', "Asignado: {$asignacion->descripcion()} → {$asignacion->docente->nombreCompleto()}.");
    }

    public function edit(Asignacion $asignacion): View
    {
        $asignacion->load(['periodo', 'curso.programa', 'docente']);

        return view('asignaciones.edit', [
            'asignacion' => $asignacion,
            'docentes' => Docente::activos()->orWhere('id', $asignacion->docente_id)->orderBy('apellidos')->orderBy('nombres')->get(),
            'cargas' => $this->servicio->cargas($asignacion->periodo), 'maximo' => (int) config('academico.reglas.carga_horaria_maxima'),
            'secciones' => AsignacionRequest::SECCIONES,
        ]);
    }

    public function update(AsignacionRequest $request, Asignacion $asignacion): RedirectResponse
    {
        try {
            $this->servicio->actualizar($asignacion, Docente::findOrFail($request->integer('docente_id')), $request->input('seccion'));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('asignaciones.index', ['periodo_id' => $asignacion->periodo_id])->with('success', 'Asignación actualizada.');
    }

    public function destroy(Asignacion $asignacion): RedirectResponse
    {
        try {
            $this->servicio->eliminar($asignacion);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Asignación eliminada: el curso quedó sin docente.');
    }
}

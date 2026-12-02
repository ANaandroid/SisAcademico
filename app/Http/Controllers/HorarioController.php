<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\HorarioRequest;
use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\Horario;
use App\Models\Periodo;
use App\Models\Programa;
use App\Services\Academico\HorarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A06: horarios por asignación y vista semanal por docente, aula o ciclo. */
class HorarioController extends Controller
{
    public function __construct(private HorarioService $servicio) {}

    public function index(Request $request): View
    {
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->first(fn ($p) => $p->estaActivo()) ?? $periodos->first();
        $filtros = [
            'docente_id' => $request->integer('docente_id') ?: null,
            'aula' => $request->filled('aula') ? HorarioService::normalizarAula($request->string('aula')) : null,
            'programa_id' => $request->integer('programa_id') ?: null,
            'ciclo' => $request->integer('ciclo') ?: null,
        ];
        $hayFiltro = array_filter($filtros) !== [];

        $bloques = $periodo && $hayFiltro
            ? Horario::with(['asignacion.curso.programa', 'asignacion.docente'])->delPeriodo($periodo->id)
                ->when($filtros['docente_id'], fn ($q, $id) => $q->whereHas('asignacion', fn ($a) => $a->where('docente_id', $id)))
                ->when($filtros['aula'], fn ($q, $aula) => $q->where('aula', $aula))
                ->when($filtros['programa_id'], fn ($q, $id) => $q->whereHas('asignacion.curso', fn ($c) => $c->where('programa_id', $id)))
                ->when($filtros['ciclo'], fn ($q, $ciclo) => $q->whereHas('asignacion.curso', fn ($c) => $c->where('ciclo', $ciclo)))
                ->orderBy('hora_inicio')->get()
            : collect();

        return view('horarios.index', [
            'periodos' => $periodos, 'periodo' => $periodo, 'filtros' => $filtros, 'hayFiltro' => $hayFiltro, 'bloques' => $bloques,
            'docentes' => Docente::orderBy('apellidos')->orderBy('nombres')->get()->mapWithKeys(fn ($d) => [$d->id => $d->nombreCompleto()]),
            'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id'),
            'aulas' => $periodo ? Horario::delPeriodo($periodo->id)->distinct()->orderBy('aula')->pluck('aula') : collect(),
        ]);
    }

    /** Horario de una asignación, con la semana del docente para ver los huecos. */
    public function edit(Asignacion $asignacion): View
    {
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios']);
        $semana = Horario::with(['asignacion.curso', 'asignacion.docente'])->delPeriodo($asignacion->periodo_id)
            ->whereHas('asignacion', fn ($q) => $q->where('docente_id', $asignacion->docente_id))->orderBy('hora_inicio')->get();

        return view('horarios.edit', [
            'asignacion' => $asignacion, 'semana' => $semana,
            'editable' => $asignacion->estaAbierta() && $asignacion->periodo->estaActivo(),
            'minutosCurso' => $asignacion->horarios->sum(fn (Horario $h) => $h->minutos()),
            'minutosDocente' => $this->servicio->minutosDocente($asignacion->docente, $asignacion->periodo_id),
            'maximo' => (int) config('academico.reglas.carga_horaria_maxima'),
            'aulas' => Horario::delPeriodo($asignacion->periodo_id)->distinct()->orderBy('aula')->pluck('aula'),
        ]);
    }

    public function store(HorarioRequest $request, Asignacion $asignacion): RedirectResponse
    {
        try {
            $this->servicio->agregar($asignacion, $request->integer('dia'), $request->input('hora_inicio'), $request->input('hora_fin'), $request->input('aula'));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bloque agregado al horario.');
    }

    public function destroy(Horario $horario): RedirectResponse
    {
        try {
            $this->servicio->eliminar($horario);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bloque quitado del horario.');
    }
}

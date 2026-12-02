<?php

namespace App\Http\Controllers;

use App\Enums\OrigenDato;
use App\Enums\TipoMatriculado;
use App\Http\Requests\MatricularRequest;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** RF-A04: estudiantes por curso y período; matrícula local cuando se trabaja sin el Sistema de Matrículas. */
class MatriculadoController extends Controller
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function index(Request $request): View
    {
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->firstWhere('estado.value', 'activo') ?? $periodos->first();

        // Cursos del período con cuántos matriculados vigentes tienen.
        $cursos = $periodo
            ? Curso::with('programa')->whereHas('matriculados', fn ($q) => $q->where('periodo_id', $periodo->id))
                ->withCount(['matriculados' => fn ($q) => $q->where('periodo_id', $periodo->id)->vigentes()])
                ->orderBy('programa_id')->orderBy('ciclo')->orderBy('nombre')->get()
            : collect();
        $curso = $cursos->firstWhere('id', $request->integer('curso_id'));
        $lista = $curso
            ? Matriculado::with('estudiante')->where('periodo_id', $periodo->id)->where('curso_id', $curso->id)
                ->join('estudiantes', 'estudiantes.id', '=', 'matriculados.estudiante_id')
                ->orderByDesc('vigente')->orderBy('estudiantes.apellidos')->orderBy('estudiantes.nombres')
                ->select('matriculados.*')->get()
            : collect();

        return view('matriculados.index', compact('periodos', 'periodo', 'cursos', 'curso', 'lista'));
    }

    /** Paso 1: período y estudiante; paso 2: cursos del programa del estudiante. */
    public function create(Request $request): View
    {
        $periodos = Periodo::locales()->orderByDesc('fecha_inicio')->pluck('nombre', 'id');
        $estudiante = Estudiante::with('programa')->find($request->integer('estudiante_id'));
        $cursos = $estudiante
            ? $estudiante->programa->cursos()->where('activo', true)->orderBy('ciclo')->orderBy('nombre')->get()->groupBy('ciclo')
            : collect();
        $yaMatriculado = $estudiante && $request->integer('periodo_id')
            ? Matriculado::where('estudiante_id', $estudiante->id)->where('periodo_id', $request->integer('periodo_id'))->pluck('curso_id')->all()
            : [];

        return view('matriculados.create', [
            'periodos' => $periodos, 'periodoId' => $request->integer('periodo_id') ?: $periodos->keys()->first(),
            'estudiante' => $estudiante, 'cursos' => $cursos, 'yaMatriculado' => $yaMatriculado,
            'estudiantes' => Estudiante::orderBy('apellidos')->orderBy('nombres')->get(['id', 'dni', 'nombres', 'apellidos']),
        ]);
    }

    public function store(MatricularRequest $request): RedirectResponse
    {
        $estudiante = Estudiante::findOrFail($request->integer('estudiante_id'));
        $periodoId = $request->integer('periodo_id');
        $cursos = Curso::findMany($request->input('cursos'));

        $nuevos = DB::transaction(function () use ($estudiante, $periodoId, $cursos, $request) {
            $nuevos = 0;
            foreach ($cursos as $curso) {
                $fila = Matriculado::firstOrCreate(
                    ['periodo_id' => $periodoId, 'curso_id' => $curso->id, 'estudiante_id' => $estudiante->id],
                    ['tipo' => $request->input("tipo.{$curso->id}", TipoMatriculado::REGULAR->value), 'ciclo_matricula' => $curso->ciclo, 'origen' => OrigenDato::LOCAL],
                );
                $nuevos += (int) $fila->wasRecentlyCreated;
            }
            $this->auditoria->registrar('matricular_local', $estudiante, $estudiante->dni.': '.$cursos->pluck('nombre')->implode(', '));

            return $nuevos;
        });

        return redirect()->route('matriculados.index', ['periodo_id' => $periodoId])
            ->with('success', "{$estudiante->nombreCompleto()}: {$nuevos} curso(s) matriculado(s).");
    }

    public function destroy(Matriculado $matriculado): RedirectResponse
    {
        abort_if($matriculado->origen === OrigenDato::MATRICULA, 403, 'Esta matrícula viene del Sistema de Matrículas: anúlela allá y vuelva a sincronizar.');
        if ($matriculado->calificaciones()->exists() || $matriculado->asistencias()->exists()) {
            return back()->with('error', 'No se puede retirar: el estudiante ya tiene notas o asistencia en este curso.');
        }
        $matriculado->load(['estudiante', 'curso']);
        $matriculado->delete();
        $this->auditoria->registrar('retirar_matricula_local', $matriculado->estudiante, $matriculado->curso->nombre);

        return back()->with('success', 'Se retiró al estudiante del curso.');
    }
}

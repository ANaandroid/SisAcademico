<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSilabo;
use App\Enums\Rol;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\MotivoRequest;
use App\Http\Requests\SilaboRequest;
use App\Models\Asignacion;
use App\Models\Periodo;
use App\Models\Silabo;
use App\Services\Academico\SilaboService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** RF-A07: sílabos. El docente ve y sube los de sus cursos (RA-05); la Unidad Académica los revisa. */
class SilaboController extends Controller
{
    public function __construct(private SilaboService $servicio) {}

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $esDocente = $usuario->tieneRol(Rol::DOCENTE);
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->first(fn ($p) => $p->estaActivo()) ?? $periodos->first();
        $estado = $request->string('estado')->toString();

        $asignaciones = $periodo
            ? Asignacion::with(['curso.programa', 'docente', 'silabo.revisor'])
                ->where('asignaciones.periodo_id', $periodo->id)
                ->when($esDocente, fn ($q) => $q->where('docente_id', $usuario->docente?->id ?? 0))
                ->when($estado === 'sin', fn ($q) => $q->doesntHave('silabo'))
                ->when(EstadoSilabo::tryFrom($estado), fn ($q, $e) => $q->whereHas('silabo', fn ($s) => $s->where('estado', $e->value)))
                ->join('cursos', 'cursos.id', '=', 'asignaciones.curso_id')->select('asignaciones.*')
                ->orderBy('cursos.programa_id')->orderBy('cursos.ciclo')->orderBy('cursos.nombre')->orderBy('asignaciones.seccion')
                ->get()
            : collect();

        return view('silabos.index', compact('esDocente', 'periodos', 'periodo', 'estado', 'asignaciones'));
    }

    public function store(SilaboRequest $request, Asignacion $asignacion): RedirectResponse
    {
        abort_unless($asignacion->docente_id === $request->user()->docente?->id, 403, 'Solo puede subir el sílabo de sus cursos.');
        try {
            $this->servicio->subir($asignacion, $request->file('archivo'));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sílabo subido. La Unidad Académica lo revisará.');
    }

    /** El PDF se muestra en el navegador; solo para la Unidad Académica y el docente del curso. */
    public function ver(Request $request, Silabo $silabo): StreamedResponse
    {
        $silabo->loadMissing('asignacion');
        $usuario = $request->user();
        abort_if($usuario->tieneRol(Rol::DOCENTE) && $silabo->asignacion->docente_id !== $usuario->docente?->id, 403);
        abort_unless(Storage::disk(SilaboService::DISCO)->exists($silabo->archivo), 404);

        return Storage::disk(SilaboService::DISCO)->response($silabo->archivo, $silabo->nombre_original, [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function aprobar(Request $request, Silabo $silabo): RedirectResponse
    {
        try {
            $this->servicio->aprobar($silabo, $request->user());
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sílabo aprobado. Se avisó al docente.');
    }

    public function observar(MotivoRequest $request, Silabo $silabo): RedirectResponse
    {
        try {
            $this->servicio->observar($silabo, $request->user(), $request->input('motivo'));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sílabo observado. Se avisó al docente para que lo corrija.');
    }
}

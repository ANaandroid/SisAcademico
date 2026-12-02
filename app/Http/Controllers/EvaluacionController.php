<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\EvaluacionRequest;
use App\Models\Asignacion;
use App\Models\Evaluacion;
use App\Services\Academico\EvaluacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** RF-A10: evaluaciones del curso (RA-02 pesos; RA-05 solo el docente del curso). */
class EvaluacionController extends Controller
{
    public function __construct(private EvaluacionService $servicio) {}

    public function index(Asignacion $asignacion): View
    {
        $this->authorize('ver', $asignacion);
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios', 'evaluaciones']);

        return view('evaluaciones.index', [
            'asignacion' => $asignacion,
            'total' => $asignacion->evaluaciones->sum('peso'),
            'plantilla' => EvaluacionService::PLANTILLA,
        ]);
    }

    public function store(EvaluacionRequest $request, Asignacion $asignacion): RedirectResponse
    {
        $this->authorize('editar', $asignacion);

        return $this->intentar(fn () => $this->servicio->crear($asignacion, $request->validated()), 'Evaluación agregada.');
    }

    public function plantilla(Asignacion $asignacion): RedirectResponse
    {
        $this->authorize('editar', $asignacion);

        return $this->intentar(fn () => $this->servicio->aplicarPlantilla($asignacion), 'Se agregaron las evaluaciones de la plantilla. Ajuste nombres y pesos si hace falta.');
    }

    public function update(EvaluacionRequest $request, Evaluacion $evaluacion): RedirectResponse
    {
        $this->authorize('editar', $evaluacion->asignacion);

        return $this->intentar(fn () => $this->servicio->actualizar($evaluacion, $request->validated()), 'Evaluación actualizada.');
    }

    public function destroy(Evaluacion $evaluacion): RedirectResponse
    {
        $this->authorize('editar', $evaluacion->asignacion);
        $this->servicio->eliminar($evaluacion);

        return back()->with('success', "Se eliminó «{$evaluacion->nombre}» y sus notas.");
    }

    private function intentar(callable $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $mensaje);
    }
}

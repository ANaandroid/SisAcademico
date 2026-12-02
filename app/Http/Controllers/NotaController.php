<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\NotasRequest;
use App\Models\Asignacion;
use App\Services\Academico\CalculoNotasService;
use App\Services\Academico\CalificacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** RF-A11: grilla de calificaciones del curso (RA-05). */
class NotaController extends Controller
{
    public function __construct(private CalificacionService $servicio) {}

    public function edit(Asignacion $asignacion, CalculoNotasService $calculo): View
    {
        $this->authorize('ver', $asignacion);
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios', 'evaluaciones']);

        return view('notas.edit', [
            'asignacion' => $asignacion,
            'estudiantes' => $asignacion->estudiantes(),
            'grilla' => $this->servicio->grilla($asignacion),
            'calculo' => $calculo->calcular($asignacion),
            'editable' => auth()->user()->can('editar', $asignacion),
            'aprobatoria' => (int) config('academico.reglas.nota_aprobatoria'),
        ]);
    }

    public function update(NotasRequest $request, Asignacion $asignacion): RedirectResponse
    {
        $this->authorize('editar', $asignacion);
        try {
            $r = $this->servicio->guardarLote($asignacion, $request->input('notas'));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $r['guardadas'] + $r['borradas'] === 0
            ? 'No había cambios que guardar.'
            : "Notas guardadas: {$r['guardadas']} nota(s) registrada(s) o corregida(s), {$r['borradas']} borrada(s).");
    }
}

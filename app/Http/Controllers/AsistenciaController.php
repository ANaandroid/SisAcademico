<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\AsistenciaRequest;
use App\Models\Asignacion;
use App\Models\Sesion;
use App\Services\Academico\AsistenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** RF-A12: sesiones y asistencia del curso (RA-03, RA-05). */
class AsistenciaController extends Controller
{
    public function __construct(private AsistenciaService $servicio) {}

    public function index(Asignacion $asignacion): View
    {
        $this->authorize('ver', $asignacion);
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios']);
        $sesiones = $asignacion->sesiones()->withCount([
            'asistencias as faltas_count' => fn ($q) => $q->where('estado', 'falta'),
            'asistencias as tardanzas_count' => fn ($q) => $q->where('estado', 'tardanza'),
        ])->get()->reverse()->values();

        return view('asistencia.index', [
            'asignacion' => $asignacion, 'sesiones' => $sesiones, 'estudiantes' => $asignacion->estudiantes(),
            'resumen' => $this->servicio->resumen($asignacion), 'maximo' => (int) config('academico.reglas.inasistencia_maxima'),
        ]);
    }

    public function create(Asignacion $asignacion): View
    {
        $this->authorize('editar', $asignacion);
        $asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios']);
        $hoy = today()->between($asignacion->periodo->fecha_inicio, $asignacion->periodo->fecha_fin) ? today() : null;

        return $this->formulario($asignacion, new Sesion(['fecha' => $hoy]), []);
    }

    public function store(AsistenciaRequest $request, Asignacion $asignacion): RedirectResponse
    {
        $this->authorize('editar', $asignacion);

        return $this->guardar($request, $asignacion, null);
    }

    public function edit(Sesion $sesion): View
    {
        $asignacion = $sesion->asignacion->load(['periodo', 'curso.programa', 'docente', 'horarios']);
        $this->authorize('editar', $asignacion);

        return $this->formulario($asignacion, $sesion, $sesion->asistencias()->get()->mapWithKeys(fn ($a) => [$a->matriculado_id => $a->estado->value])->all());
    }

    public function update(AsistenciaRequest $request, Sesion $sesion): RedirectResponse
    {
        $this->authorize('editar', $sesion->asignacion);

        return $this->guardar($request, $sesion->asignacion, $sesion);
    }

    public function destroy(Sesion $sesion): RedirectResponse
    {
        $this->authorize('editar', $sesion->asignacion);
        $this->servicio->eliminar($sesion);

        return back()->with('success', 'Sesión eliminada con su asistencia.');
    }

    private function formulario(Asignacion $asignacion, Sesion $sesion, array $estados): View
    {
        return view('asistencia.form', ['asignacion' => $asignacion, 'sesion' => $sesion, 'estados' => $estados, 'estudiantes' => $asignacion->estudiantes()]);
    }

    private function guardar(AsistenciaRequest $request, Asignacion $asignacion, ?Sesion $sesion): RedirectResponse
    {
        try {
            $sesion = $this->servicio->guardar($asignacion, $request->input('fecha'), $request->input('tema'), $request->input('estados'), $sesion);
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('asistencia.index', $asignacion)->with('success', 'Asistencia del '.Carbon::parse($sesion->fecha)->format('d/m/Y').' guardada.');
    }
}

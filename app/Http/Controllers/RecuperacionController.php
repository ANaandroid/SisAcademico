<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\RecuperacionRequest;
use App\Models\Asignacion;
use App\Services\Academico\RecuperacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** RF-A15 y RA-04: notas de recuperación y su acta. */
class RecuperacionController extends Controller
{
    public function __construct(private RecuperacionService $servicio) {}

    public function guardar(RecuperacionRequest $request, Asignacion $asignacion): RedirectResponse
    {
        $this->authorize('recuperar', $asignacion);
        try {
            $n = $this->servicio->guardar($asignacion, $request->input('notas'));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $n ? "Recuperación guardada ({$n} cambio(s))." : 'No había cambios que guardar.');
    }

    public function cerrar(Request $request, Asignacion $asignacion): RedirectResponse
    {
        $this->authorize('recuperar', $asignacion);
        try {
            $acta = $this->servicio->cerrar($asignacion, $request->user());
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Recuperación cerrada. El acta {$acta->codigo} pasó a la Unidad Académica para su aprobación.");
    }
}

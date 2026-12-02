<?php

namespace App\Http\Controllers;

use App\Models\Periodo;
use App\Services\Academico\AvanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A08: panel «Avance» del período. */
class AvanceController extends Controller
{
    public function __invoke(Request $request, AvanceService $servicio): View
    {
        $periodos = Periodo::orderByDesc('fecha_inicio')->get();
        $periodo = $periodos->firstWhere('id', $request->integer('periodo_id')) ?? $periodos->first(fn ($p) => $p->estaActivo()) ?? $periodos->first();

        return view('avance.index', ['periodos' => $periodos, 'periodo' => $periodo] + ($periodo ? $servicio->resumen($periodo) : []));
    }
}

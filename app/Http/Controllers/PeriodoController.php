<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPeriodo;
use App\Http\Requests\PeriodoRequest;
use App\Models\Periodo;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** RF-A04: períodos lectivos (importados de Matrícula, o locales sin conexión). */
class PeriodoController extends Controller
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function index(): View
    {
        return view('periodos.index', ['periodos' => Periodo::withCount(['matriculados' => fn ($q) => $q->vigentes()])->orderByDesc('fecha_inicio')->paginate(15)]);
    }

    public function create(): View
    {
        return view('periodos.form', ['periodo' => new Periodo(['estado' => EstadoPeriodo::INACTIVO]), 'estados' => EstadoPeriodo::options()]);
    }

    public function store(PeriodoRequest $request): RedirectResponse
    {
        $periodo = Periodo::create($request->validated());
        $this->auditoria->registrar('crear_periodo', $periodo, $periodo->nombre.' (local)');

        return redirect()->route('periodos.index')->with('success', 'Período registrado.');
    }

    public function edit(Periodo $periodo): View
    {
        $this->soloLocal($periodo);

        return view('periodos.form', ['periodo' => $periodo, 'estados' => EstadoPeriodo::options()]);
    }

    public function update(PeriodoRequest $request, Periodo $periodo): RedirectResponse
    {
        $this->soloLocal($periodo);
        $periodo->update($request->validated());
        $this->auditoria->registrarCambios('actualizar_periodo', $periodo);

        return redirect()->route('periodos.index')->with('success', 'Período actualizado.');
    }

    public function destroy(Periodo $periodo): RedirectResponse
    {
        $this->soloLocal($periodo);
        if ($periodo->matriculados()->exists()) {
            return back()->with('error', 'No se puede eliminar: el período tiene matriculados.');
        }
        $periodo->delete();
        $this->auditoria->registrar('eliminar_periodo', 'Periodo', $periodo->nombre);

        return back()->with('success', 'Período eliminado.');
    }
}

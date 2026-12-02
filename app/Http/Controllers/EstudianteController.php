<?php

namespace App\Http\Controllers;

use App\Enums\EstadoEstudiante;
use App\Http\Requests\EstudianteRequest;
use App\Models\Estudiante;
use App\Models\Programa;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A04: estudiantes (importados con sus matrículas, o locales sin conexión). */
class EstudianteController extends Controller
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));
        $programaId = $request->integer('programa_id') ?: null;
        $estudiantes = Estudiante::with('programa')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('dni', 'like', "%{$buscar}%")
                ->orWhere('nombres', 'like', "%{$buscar}%")->orWhere('apellidos', 'like', "%{$buscar}%")))
            ->when($programaId, fn ($q, $v) => $q->where('programa_id', $v))
            ->orderBy('apellidos')->orderBy('nombres')
            ->paginate(20)->withQueryString();

        return view('estudiantes.index', ['estudiantes' => $estudiantes, 'buscar' => $buscar, 'programaId' => $programaId, 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id')]);
    }

    public function show(Estudiante $estudiante): View
    {
        $estudiante->load(['programa', 'matriculados' => fn ($q) => $q->with(['periodo', 'curso'])->latest('id')]);

        return view('estudiantes.show', compact('estudiante'));
    }

    public function create(): View
    {
        return view('estudiantes.form', $this->datosForm(new Estudiante(['ciclo_actual' => 1, 'estado' => EstadoEstudiante::ACTIVO])));
    }

    public function store(EstudianteRequest $request): RedirectResponse
    {
        $estudiante = Estudiante::create($request->validated());
        $this->auditoria->registrar('crear_estudiante', $estudiante, $estudiante->dni.' (local)');

        return redirect()->route('estudiantes.show', $estudiante)->with('success', 'Estudiante registrado.');
    }

    public function edit(Estudiante $estudiante): View
    {
        $this->soloLocal($estudiante);

        return view('estudiantes.form', $this->datosForm($estudiante));
    }

    public function update(EstudianteRequest $request, Estudiante $estudiante): RedirectResponse
    {
        $this->soloLocal($estudiante);
        $estudiante->update($request->validated());
        $this->auditoria->registrarCambios('actualizar_estudiante', $estudiante);

        return redirect()->route('estudiantes.show', $estudiante)->with('success', 'Datos actualizados.');
    }

    public function destroy(Estudiante $estudiante): RedirectResponse
    {
        $this->soloLocal($estudiante);
        if ($estudiante->matriculados()->exists()) {
            return back()->with('error', 'No se puede eliminar: el estudiante tiene matrículas.');
        }
        $estudiante->delete();
        $this->auditoria->registrar('eliminar_estudiante', 'Estudiante', $estudiante->dni);

        return redirect()->route('estudiantes.index')->with('success', 'Estudiante eliminado.');
    }

    private function datosForm(Estudiante $estudiante): array
    {
        return ['estudiante' => $estudiante, 'programas' => Programa::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id'), 'estados' => EstadoEstudiante::options()];
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProgramaRequest;
use App\Models\Programa;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A04: programas de estudio. */
class ProgramaController extends Controller
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function index(): View
    {
        return view('programas.index', ['programas' => Programa::withCount(['cursos', 'estudiantes'])->orderBy('nombre')->paginate(15)]);
    }

    public function create(): View
    {
        return view('programas.form', ['programa' => new Programa(['duracion_ciclos' => 6, 'activo' => true])]);
    }

    public function store(ProgramaRequest $request): RedirectResponse
    {
        $programa = Programa::create($request->validated() + ['activo' => $request->boolean('activo')]);
        $this->auditoria->registrar('crear_programa', $programa, $programa->nombre.' (local)');

        return redirect()->route('programas.index')->with('success', 'Programa registrado.');
    }

    public function edit(Programa $programa): View
    {
        $this->soloLocal($programa);

        return view('programas.form', compact('programa'));
    }

    public function update(ProgramaRequest $request, Programa $programa): RedirectResponse
    {
        $this->soloLocal($programa);
        $programa->update($request->validated() + ['activo' => $request->boolean('activo')]);
        $this->auditoria->registrarCambios('actualizar_programa', $programa);

        return redirect()->route('programas.index')->with('success', 'Programa actualizado.');
    }

    public function destroy(Request $request, Programa $programa): RedirectResponse
    {
        $this->soloLocal($programa);
        if ($programa->cursos()->exists() || $programa->estudiantes()->exists()) {
            return back()->with('error', 'No se puede eliminar: el programa tiene cursos o estudiantes.');
        }
        $programa->delete();
        $this->auditoria->registrar('eliminar_programa', 'Programa', $programa->nombre);

        return back()->with('success', 'Programa eliminado.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\CursoRequest;
use App\Models\Curso;
use App\Models\Programa;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A04: cursos (unidades didácticas) del plan de estudios. */
class CursoController extends Controller
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function index(Request $request): View
    {
        $programaId = $request->integer('programa_id') ?: null;
        $ciclo = $request->integer('ciclo') ?: null;
        $buscar = trim((string) $request->query('buscar'));
        $cursos = Curso::with('programa')
            ->when($programaId, fn ($q, $v) => $q->where('programa_id', $v))
            ->when($ciclo, fn ($q, $v) => $q->where('ciclo', $v))
            ->when($buscar !== '', fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"))
            ->orderBy('programa_id')->orderBy('ciclo')->orderBy('nombre')
            ->paginate(20)->withQueryString();

        return view('cursos.index', [
            'cursos' => $cursos, 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id'),
            'programaId' => $programaId, 'ciclo' => $ciclo, 'buscar' => $buscar,
        ]);
    }

    public function create(Request $request): View
    {
        return view('cursos.form', ['curso' => new Curso(['programa_id' => $request->integer('programa_id') ?: null, 'activo' => true, 'creditos' => 3, 'horas' => 4]), 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id')]);
    }

    public function store(CursoRequest $request): RedirectResponse
    {
        $curso = Curso::create($request->validated() + ['activo' => $request->boolean('activo')]);
        $this->auditoria->registrar('crear_curso', $curso, $curso->nombre.' (local)');

        return redirect()->route('cursos.index', ['programa_id' => $curso->programa_id, 'ciclo' => $curso->ciclo])->with('success', 'Curso registrado.');
    }

    public function edit(Curso $curso): View
    {
        $this->soloLocal($curso);

        return view('cursos.form', ['curso' => $curso, 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id')]);
    }

    public function update(CursoRequest $request, Curso $curso): RedirectResponse
    {
        $this->soloLocal($curso);
        $curso->update($request->validated() + ['activo' => $request->boolean('activo')]);
        $this->auditoria->registrarCambios('actualizar_curso', $curso);

        return redirect()->route('cursos.index', ['programa_id' => $curso->programa_id, 'ciclo' => $curso->ciclo])->with('success', 'Curso actualizado.');
    }

    public function destroy(Curso $curso): RedirectResponse
    {
        $this->soloLocal($curso);
        if ($curso->matriculados()->exists()) {
            return back()->with('error', 'No se puede eliminar: el curso tiene matriculados.');
        }
        $curso->delete();
        $this->auditoria->registrar('eliminar_curso', 'Curso', $curso->nombre);

        return back()->with('success', 'Curso eliminado.');
    }
}

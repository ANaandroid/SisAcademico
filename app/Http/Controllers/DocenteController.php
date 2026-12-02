<?php

namespace App\Http\Controllers;

use App\Enums\CondicionDocente;
use App\Http\Requests\DocenteRequest;
use App\Models\Docente;
use App\Services\DocenteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A02: registro de docentes (Administrador y Jefe de Unidad Académica). */
class DocenteController extends Controller
{
    public function __construct(private DocenteService $servicio) {}

    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));
        $estado = $request->query('estado');
        $docentes = Docente::query()->with('user')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('dni', 'like', "%{$buscar}%")
                ->orWhere('nombres', 'like', "%{$buscar}%")->orWhere('apellidos', 'like', "%{$buscar}%")))
            ->when(in_array($estado, ['activo', 'inactivo'], true), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('estado', $estado === 'activo')))
            ->orderBy('apellidos')->orderBy('nombres')
            ->paginate(15)->withQueryString();

        return view('docentes.index', compact('docentes', 'buscar', 'estado'));
    }

    public function create(): View
    {
        return view('docentes.form', ['docente' => new Docente(['condicion' => CondicionDocente::CONTRATADO]), 'condiciones' => CondicionDocente::options()]);
    }

    public function store(DocenteRequest $request): RedirectResponse
    {
        $docente = $this->servicio->registrar($request->validated());

        return redirect()->route('docentes.index')
            ->with('success', 'Docente registrado. Se envió a '.$docente->user->email.' el enlace para crear su contraseña.');
    }

    public function edit(Docente $docente): View
    {
        return view('docentes.form', ['docente' => $docente->load('user'), 'condiciones' => CondicionDocente::options()]);
    }

    public function update(DocenteRequest $request, Docente $docente): RedirectResponse
    {
        $this->servicio->actualizar($docente, $request->validated());

        return redirect()->route('docentes.index')->with('success', 'Datos del docente actualizados.');
    }

    public function estado(Docente $docente): RedirectResponse
    {
        $activar = ! $docente->user->estado;
        $this->servicio->cambiarEstado($docente, $activar);

        return back()->with('success', $activar ? 'Docente activado.' : 'Docente desactivado: ya no puede ingresar al sistema.');
    }

    public function enlace(Docente $docente): RedirectResponse
    {
        if (! $docente->user->estado) {
            return back()->with('error', 'Active al docente antes de enviarle el enlace.');
        }

        return $this->servicio->enviarEnlace($docente)
            ? back()->with('success', 'Se envió el enlace para crear la contraseña a '.$docente->user->email.'.')
            : back()->with('error', 'No se pudo enviar el correo. Revise la configuración de correo e inténtelo de nuevo.');
    }
}

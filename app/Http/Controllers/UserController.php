<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\SesionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-02: gestión de usuarios y roles (Administrador). Todo cambio queda en la auditoría (RNF-08). */
class UserController extends Controller
{
    public function __construct(private AuditoriaService $auditoria, private SesionService $sesiones) {}

    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));
        $usuarios = User::query()->with('docente')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$buscar}%")->orWhere('email', 'like', "%{$buscar}%")))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('usuarios.index', compact('usuarios', 'buscar'));
    }

    public function create(): View
    {
        return view('usuarios.form', ['usuario' => new User(['estado' => true]), 'roles' => $this->roles()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $usuario = User::create($request->validated() + ['estado' => $request->boolean('estado')]);
        $this->auditoria->registrar('crear_usuario', $usuario, $usuario->email.' · rol '.$usuario->role->value);

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.form', ['usuario' => $usuario, 'roles' => $this->roles($usuario)]);
    }

    public function update(UserRequest $request, User $usuario): RedirectResponse
    {
        $datos = $request->validated();
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        $usuario->update($datos + ['estado' => $request->boolean('estado')]);
        $this->auditoria->registrarCambios('actualizar_usuario', $usuario);

        // Contraseña cambiada por el Administrador o cuenta desactivada: se cierran sus sesiones abiertas.
        if ($usuario->wasChanged('password') || ($usuario->wasChanged('estado') && ! $usuario->estado)) {
            $this->sesiones->cerrar($usuario);
        }

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->is($request->user())) {
            return back()->with('error', 'No puede desactivar su propia cuenta.');
        }
        if ($usuario->role === Rol::ADMIN && ! User::where('role', Rol::ADMIN->value)->where('estado', true)->whereKeyNot($usuario->id)->exists()) {
            return back()->with('error', 'Debe quedar al menos un Administrador activo.');
        }
        $usuario->update(['estado' => false]);
        $this->sesiones->cerrar($usuario);
        $this->auditoria->registrar('desactivar_usuario', $usuario, $usuario->email);

        return back()->with('success', 'Usuario desactivado.');
    }

    /** @return array<string, string> */
    private function roles(?User $usuario = null): array
    {
        return $usuario?->role === Rol::DOCENTE
            ? [Rol::DOCENTE->value => Rol::DOCENTE->label()]
            : collect(Rol::options())->except(Rol::DOCENTE->value)->all();
    }
}

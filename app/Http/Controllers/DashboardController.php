<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Models\Docente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Panel de inicio según el rol. Los indicadores de cursos, sílabos y actas se suman en las fases 3 a 5. */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $usuario = $request->user();

        if ($usuario->tieneRol(Rol::DOCENTE)) {
            return view('dashboard', ['docente' => $usuario->docente]);
        }

        return view('dashboard', [
            'indicadores' => [
                ['texto' => 'Docentes activos', 'valor' => Docente::activos()->count(), 'icono' => 'person-video3', 'ruta' => route('docentes.index', ['estado' => 'activo'])],
                ['texto' => 'Docentes inactivos', 'valor' => Docente::whereHas('user', fn ($q) => $q->where('estado', false))->count(), 'icono' => 'person-dash', 'ruta' => route('docentes.index', ['estado' => 'inactivo'])],
                ['texto' => 'Usuarios de gestión', 'valor' => User::where('role', '!=', Rol::DOCENTE->value)->where('estado', true)->count(), 'icono' => 'person-gear', 'ruta' => $usuario->tieneRol(Rol::ADMIN) ? route('usuarios.index') : null],
            ],
        ]);
    }
}

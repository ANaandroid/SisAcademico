<?php

namespace App\Http\Controllers;

use App\Enums\EstadoActa;
use App\Enums\Rol;
use App\Models\Acta;
use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\Periodo;
use App\Models\User;
use App\Services\Academico\AvanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Panel de inicio según el rol. Para la gestión, los pendientes del período activo (RF-A08). */
class DashboardController extends Controller
{
    public function index(Request $request, AvanceService $avanceService): View
    {
        $usuario = $request->user();

        if ($usuario->tieneRol(Rol::DOCENTE)) {
            $periodo = Periodo::activo()->first();
            $asignaciones = $periodo && $usuario->docente
                ? Asignacion::query()->select('asignaciones.*')->conMatriculados()->with(['curso.programa', 'horarios', 'silabo', 'periodo'])
                    ->where('periodo_id', $periodo->id)->where('docente_id', $usuario->docente->id)->get()
                : collect();

            return view('dashboard', ['docente' => $usuario->docente, 'periodo' => $periodo, 'asignaciones' => $asignaciones]);
        }

        $periodo = Periodo::activo()->first();
        $avance = $periodo ? $avanceService->resumen($periodo)['totales'] : null;

        return view('dashboard', [
            'periodo' => $periodo,
            'indicadores' => [
                ...($avance ? [
                    ['texto' => "Cursos sin docente ({$periodo->nombre})", 'valor' => $avance['sin_docente'], 'icono' => 'person-x', 'ruta' => route('avance').'#sin-docente'],
                    ['texto' => 'Sílabos por revisar', 'valor' => $avance['silabo_pendiente'], 'icono' => 'file-earmark-text', 'ruta' => route('silabos.index', ['estado' => 'pendiente'])],
                    ['texto' => 'Actas por aprobar', 'valor' => Acta::where('estado', EstadoActa::BORRADOR->value)->count(), 'icono' => 'file-earmark-check', 'ruta' => route('actas.index', ['estado' => 'borrador'])],
                    ['texto' => 'Asignaciones con notas sin cerrar', 'valor' => $avance['notas_abiertas'], 'icono' => 'journal-x', 'ruta' => route('avance').'#por-docente'],
                ] : []),
                ['texto' => 'Docentes activos', 'valor' => Docente::activos()->count(), 'icono' => 'person-video3', 'ruta' => route('docentes.index', ['estado' => 'activo'])],
                ['texto' => 'Docentes inactivos', 'valor' => Docente::whereHas('user', fn ($q) => $q->where('estado', false))->count(), 'icono' => 'person-dash', 'ruta' => route('docentes.index', ['estado' => 'inactivo'])],
                ['texto' => 'Usuarios de gestión', 'valor' => User::where('role', '!=', Rol::DOCENTE->value)->where('estado', true)->count(), 'icono' => 'person-gear', 'ruta' => $usuario->tieneRol(Rol::ADMIN) ? route('usuarios.index') : null],
            ],
        ]);
    }
}

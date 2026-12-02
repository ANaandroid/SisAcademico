<?php

namespace App\Services\Academico;

use App\Enums\EstadoAsistencia;
use App\Exceptions\ReglaNegocioException;
use App\Models\Asignacion;
use App\Models\Asistencia;
use App\Models\Sesion;
use App\Services\AuditoriaService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** RF-A12 y RA-03: sesiones, asistencia y porcentaje de inasistencia (más del máximo → DPI). */
class AsistenciaService
{
    public function __construct(private AuditoriaService $auditoria) {}

    /**
     * Crea la sesión o actualiza una existente con su asistencia.
     *
     * @param  array<int|string, string>  $estados  matriculado_id => estado
     */
    public function guardar(Asignacion $asignacion, string $fecha, ?string $tema, array $estados, ?Sesion $sesion = null): Sesion
    {
        $asignacion->loadMissing('periodo');
        $dia = Carbon::parse($fecha)->startOfDay();
        if ($dia->lt($asignacion->periodo->fecha_inicio) || $dia->gt($asignacion->periodo->fecha_fin)) {
            throw new ReglaNegocioException("La fecha debe estar dentro del período {$asignacion->periodo->nombre} ({$asignacion->periodo->fecha_inicio->format('d/m/Y')} – {$asignacion->periodo->fecha_fin->format('d/m/Y')}).");
        }
        if ($dia->gt(today())) {
            throw new ReglaNegocioException('No se registra asistencia de una fecha futura.');
        }
        $repetida = $asignacion->sesiones()->whereDate('fecha', $dia)->when($sesion, fn ($q) => $q->whereKeyNot($sesion->id))->exists();
        if ($repetida) {
            throw new ReglaNegocioException('Ya hay una sesión el '.$dia->format('d/m/Y').'. Edítela en vez de crear otra.');
        }
        $estudiantes = $asignacion->matriculados()->pluck('id')->all();
        if (array_diff(array_map('intval', array_keys($estados)), $estudiantes) !== []) {
            throw new ReglaNegocioException('La lista no corresponde a este curso. Recargue la página e intente de nuevo.');
        }

        return DB::transaction(function () use ($asignacion, $dia, $tema, $estados, $sesion, $estudiantes) {
            $nueva = $sesion === null;
            $sesion ??= new Sesion(['asignacion_id' => $asignacion->id]);
            $sesion->fill(['fecha' => $dia, 'tema' => $tema])->save();
            // Quien no figura en el formulario (p. ej. se matriculó después) queda como presente.
            foreach ($estudiantes as $id) {
                Asistencia::updateOrCreate(['sesion_id' => $sesion->id, 'matriculado_id' => $id], ['estado' => $estados[$id] ?? EstadoAsistencia::PRESENTE->value]);
            }
            $faltas = collect($estados)->filter(fn ($e) => $e === EstadoAsistencia::FALTA->value)->count();
            $this->auditoria->registrar($nueva ? 'registrar_asistencia' : 'corregir_asistencia', $asignacion, "{$asignacion->descripcion()}: sesión del {$dia->format('d/m/Y')}, {$faltas} falta(s)");

            return $sesion;
        });
    }

    public function eliminar(Sesion $sesion): void
    {
        $sesion->delete();
        $this->auditoria->registrar('eliminar_sesion', $sesion->asignacion, "{$sesion->asignacion->descripcion()}: sesión del {$sesion->fecha->format('d/m/Y')}");
    }

    /**
     * Resumen por estudiante. El % se calcula sobre las sesiones en que figura (las justificadas no cuentan como falta).
     *
     * @return array<int, array{sesiones: int, presente: int, tardanza: int, falta: int, justificada: int, faltas_computables: int, porcentaje: float, dpi: bool}>
     */
    public function resumen(Asignacion $asignacion): array
    {
        $porTardanzas = (int) config('academico.reglas.tardanzas_por_falta');
        $maximo = (float) config('academico.reglas.inasistencia_maxima');
        $conteos = Asistencia::whereIn('sesion_id', $asignacion->sesiones()->select('id'))
            ->groupBy('matriculado_id', 'estado')->selectRaw('matriculado_id, estado, count(*) as total')->get()
            ->groupBy('matriculado_id');

        $resumen = [];
        foreach ($asignacion->matriculados()->pluck('id') as $id) {
            $fila = ['presente' => 0, 'tardanza' => 0, 'falta' => 0, 'justificada' => 0];
            foreach ($conteos->get($id, collect()) as $c) {
                $fila[$c->estado->value] = (int) $c->total;
            }
            $sesiones = array_sum($fila);
            $computables = $fila['falta'] + ($porTardanzas > 0 ? intdiv($fila['tardanza'], $porTardanzas) : 0);
            $porcentaje = $sesiones > 0 ? round($computables * 100 / $sesiones, 1) : 0.0;
            $resumen[$id] = ['sesiones' => $sesiones] + $fila + ['faltas_computables' => $computables, 'porcentaje' => $porcentaje, 'dpi' => $porcentaje > $maximo];
        }

        return $resumen;
    }
}

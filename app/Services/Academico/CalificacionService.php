<?php

namespace App\Services\Academico;

use App\Exceptions\ReglaNegocioException;
use App\Models\Asignacion;
use App\Models\Calificacion;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\DB;

/** RF-A11: guardado por lotes de la grilla de notas (solo lo que cambió, en una transacción). */
class CalificacionService
{
    public function __construct(private AuditoriaService $auditoria) {}

    /** @return array<int, array<int, int>> [matriculado_id][evaluacion_id] => nota */
    public function grilla(Asignacion $asignacion): array
    {
        $grilla = [];
        Calificacion::whereIn('evaluacion_id', $asignacion->evaluaciones()->select('id'))->get(['evaluacion_id', 'matriculado_id', 'nota'])
            ->each(function (Calificacion $c) use (&$grilla) {
                $grilla[$c->matriculado_id][$c->evaluacion_id] = $c->nota;
            });

        return $grilla;
    }

    /**
     * @param  array<int|string, array<int|string, mixed>>  $notas  [matriculado_id][evaluacion_id] => nota o vacío (vacío = borrar)
     * @return array{guardadas: int, borradas: int}
     */
    public function guardarLote(Asignacion $asignacion, array $notas): array
    {
        $estudiantes = $asignacion->matriculados()->pluck('id')->all();
        $evaluaciones = $asignacion->evaluaciones()->pluck('id')->all();
        foreach ($notas as $matriculadoId => $fila) {
            $ajenas = array_diff(array_keys($fila), $evaluaciones);
            if (! in_array((int) $matriculadoId, $estudiantes, true) || $ajenas !== []) {
                throw new ReglaNegocioException('La planilla no corresponde a este curso. Recargue la página e intente de nuevo.');
            }
        }

        $actual = $this->grilla($asignacion);
        $resultado = ['guardadas' => 0, 'borradas' => 0];

        DB::transaction(function () use ($notas, $actual, $asignacion, &$resultado) {
            foreach ($notas as $matriculadoId => $fila) {
                foreach ($fila as $evaluacionId => $valor) {
                    $previa = $actual[$matriculadoId][$evaluacionId] ?? null;
                    $nueva = $valor === null || $valor === '' ? null : (int) $valor;
                    if ($nueva === $previa) {
                        continue;
                    }
                    $clave = ['evaluacion_id' => $evaluacionId, 'matriculado_id' => $matriculadoId];
                    if ($nueva === null) {
                        Calificacion::where($clave)->delete();
                        $resultado['borradas']++;
                    } else {
                        Calificacion::updateOrCreate($clave, ['nota' => $nueva]);
                        $resultado['guardadas']++;
                    }
                }
            }
            if ($resultado['guardadas'] + $resultado['borradas'] > 0) {
                $this->auditoria->registrar('guardar_notas', $asignacion, "{$asignacion->descripcion()}: {$resultado['guardadas']} nota(s) guardada(s), {$resultado['borradas']} borrada(s)");
            }
        });

        return $resultado;
    }
}

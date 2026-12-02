<?php

namespace App\Services\Academico;

use App\Enums\CondicionNota;
use App\Models\Asignacion;

/**
 * RA-01 a RA-04: promedio ponderado, redondeo, DPI y condición.
 * resultado() es puro (sin base de datos); calcular() reúne los datos del curso.
 */
class CalculoNotasService
{
    public function __construct(private CalificacionService $calificaciones, private AsistenciaService $asistencia) {}

    /** @return array<int, ResultadoNota> matriculado_id => resultado */
    public function calcular(Asignacion $asignacion): array
    {
        $pesos = $asignacion->evaluaciones()->pluck('peso', 'id')->map(fn ($p) => (int) $p)->all();
        $grilla = $this->calificaciones->grilla($asignacion);
        $asistencia = $this->asistencia->resumen($asignacion);

        $resultados = [];
        foreach (array_keys($asistencia) as $id) {
            $resultados[$id] = $this->resultado($grilla[$id] ?? [], $pesos, $asistencia[$id]['porcentaje']);
        }

        return $resultados;
    }

    /**
     * @param  array<int, int>  $notas  evaluacion_id => nota (0–20)
     * @param  array<int, int>  $pesos  evaluacion_id => peso en %
     */
    public function resultado(array $notas, array $pesos, float $inasistencia): ResultadoNota
    {
        $reglas = config('academico.reglas');
        $faltantes = count(array_diff_key($pesos, $notas));

        // RA-03: más del máximo de inasistencias → DPI, nota 00, sin recuperación (aunque falten notas).
        if ($inasistencia > (float) $reglas['inasistencia_maxima']) {
            return new ResultadoNota(null, 0, $inasistencia, CondicionNota::DPI, false, $faltantes);
        }
        // RA-02: sin pesos al 100 % o con notas por registrar, todavía no hay promedio.
        if ($pesos === [] || array_sum($pesos) !== 100 || $faltantes > 0) {
            return new ResultadoNota(null, null, $inasistencia, CondicionNota::PENDIENTE, false, $faltantes);
        }

        // En enteros para no arrastrar errores de coma flotante: Σ nota × peso está en centésimos.
        $centesimos = 0;
        foreach ($pesos as $id => $peso) {
            $centesimos += $notas[$id] * $peso;
        }
        $final = intdiv($centesimos + 50, 100); // RA-01: la fracción ≥ 0,5 sube
        $aprobado = $final >= (int) $reglas['nota_aprobatoria'];
        $recupera = ! $aprobado && $final >= (int) $reglas['recuperacion_desde'] && $final <= (int) $reglas['recuperacion_hasta'];

        return new ResultadoNota($centesimos / 100, $final, $inasistencia, $aprobado ? CondicionNota::APROBADO : CondicionNota::DESAPROBADO, $recupera, 0);
    }
}

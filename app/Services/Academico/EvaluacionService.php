<?php

namespace App\Services\Academico;

use App\Exceptions\ReglaNegocioException;
use App\Models\Asignacion;
use App\Models\Evaluacion;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\DB;

/** RF-A10 y RA-02: evaluaciones de una asignación; los pesos nunca pasan de 100 % y para cerrar deben sumar 100 %. */
class EvaluacionService
{
    public const MAXIMO = 12;

    /** Plantilla sugerida cuando el curso aún no tiene evaluaciones. */
    public const PLANTILLA = [['Prácticas', 30], ['Trabajo o proyecto', 30], ['Evaluación final', 40]];

    public function __construct(private AuditoriaService $auditoria) {}

    /** @param array{nombre: string, peso: int, fecha?: ?string} $datos */
    public function crear(Asignacion $asignacion, array $datos): Evaluacion
    {
        if ($asignacion->evaluaciones()->count() >= self::MAXIMO) {
            throw new ReglaNegocioException('Puede registrar hasta '.self::MAXIMO.' evaluaciones por curso.');
        }
        $this->validarPeso($asignacion, (int) $datos['peso']);

        $evaluacion = $asignacion->evaluaciones()->create($datos + ['orden' => (int) $asignacion->evaluaciones()->max('orden') + 1]);
        $this->auditoria->registrar('crear_evaluacion', $asignacion, "{$asignacion->descripcion()}: {$evaluacion->nombre} ({$evaluacion->peso} %)");

        return $evaluacion;
    }

    public function actualizar(Evaluacion $evaluacion, array $datos): Evaluacion
    {
        $this->validarPeso($evaluacion->asignacion, (int) $datos['peso'], $evaluacion);
        $evaluacion->update($datos);
        $this->auditoria->registrarCambios('actualizar_evaluacion', $evaluacion);

        return $evaluacion;
    }

    /** Borra la evaluación y sus notas. */
    public function eliminar(Evaluacion $evaluacion): void
    {
        $evaluacion->delete();
        $this->auditoria->registrar('eliminar_evaluacion', $evaluacion->asignacion, "{$evaluacion->asignacion->descripcion()}: {$evaluacion->nombre}");
    }

    public function aplicarPlantilla(Asignacion $asignacion): void
    {
        if ($asignacion->evaluaciones()->exists()) {
            throw new ReglaNegocioException('La plantilla solo se usa cuando el curso no tiene evaluaciones.');
        }
        DB::transaction(function () use ($asignacion) {
            foreach (self::PLANTILLA as $i => [$nombre, $peso]) {
                $asignacion->evaluaciones()->create(['nombre' => $nombre, 'peso' => $peso, 'orden' => $i + 1]);
            }
            $this->auditoria->registrar('crear_evaluacion', $asignacion, $asignacion->descripcion().': plantilla '.collect(self::PLANTILLA)->map(fn ($p) => "{$p[0]} {$p[1]} %")->implode(', '));
        });
    }

    public static function totalPesos(Asignacion $asignacion): int
    {
        return (int) $asignacion->evaluaciones()->sum('peso');
    }

    private function validarPeso(Asignacion $asignacion, int $peso, ?Evaluacion $excepto = null): void
    {
        $otros = (int) $asignacion->evaluaciones()->when($excepto, fn ($q) => $q->whereKeyNot($excepto->id))->sum('peso');
        if ($otros + $peso > 100) {
            throw new ReglaNegocioException('Los pesos sumarían '.($otros + $peso).' %; no pueden pasar de 100 %. Disponible: '.(100 - $otros).' %.');
        }
    }
}

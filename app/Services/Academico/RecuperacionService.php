<?php

namespace App\Services\Academico;

use App\Enums\EstadoActa;
use App\Enums\EstadoAsignacion;
use App\Enums\TipoActa;
use App\Exceptions\ReglaNegocioException;
use App\Models\Acta;
use App\Models\Asignacion;
use App\Models\Matriculado;
use App\Models\Recuperacion;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * RF-A15 y RA-04: evaluación de recuperación. Tienen derecho los desaprobados del acta regular aprobada
 * con nota final dentro del rango (por defecto 10–12; los DPI no). Se cierra con el acta de recuperación.
 */
class RecuperacionService
{
    public function __construct(private AuditoriaService $auditoria, private ActaService $actas) {}

    /** El acta regular vigente (aprobada o enviada). */
    public function actaRegular(Asignacion $asignacion): ?Acta
    {
        return $asignacion->actas()->where('tipo', TipoActa::REGULAR->value)
            ->whereIn('estado', [EstadoActa::APROBADA->value, EstadoActa::ENVIADA->value])->first();
    }

    /** @return Collection<int, array<string, mixed>> filas del acta regular con derecho a recuperación, por matriculado_id */
    public function elegibles(Asignacion $asignacion): Collection
    {
        $acta = $this->actaRegular($asignacion);

        return collect($acta?->notas ?? [])->filter(fn ($f) => $f['recupera'] ?? false)->keyBy('matriculado_id');
    }

    /** Acta de recuperación en curso o terminada (la observada no cuenta: el docente corrige y vuelve a cerrar). */
    public function actaRecuperacion(Asignacion $asignacion): ?Acta
    {
        return $asignacion->actas()->where('tipo', TipoActa::RECUPERACION->value)->where('estado', '!=', EstadoActa::OBSERVADA->value)->first();
    }

    /** @return array<int, int> matriculado_id => nota */
    public function notas(Asignacion $asignacion): array
    {
        return Recuperacion::whereIn('matriculado_id', $this->elegibles($asignacion)->keys())->pluck('nota', 'matriculado_id')->map(fn ($n) => (int) $n)->all();
    }

    /** @param  array<int|string, mixed>  $notas  matriculado_id => nota o vacío */
    public function guardar(Asignacion $asignacion, array $notas): int
    {
        $this->exigirAbierta($asignacion);
        $elegibles = $this->elegibles($asignacion);
        if (array_diff(array_map('intval', array_keys($notas)), $elegibles->keys()->all()) !== []) {
            throw new ReglaNegocioException('Solo se registra recuperación de los estudiantes con derecho a ella.');
        }

        return DB::transaction(function () use ($asignacion, $notas) {
            $cambios = 0;
            foreach ($notas as $id => $valor) {
                $actual = Recuperacion::where('matriculado_id', $id)->value('nota');
                $nueva = $valor === null || $valor === '' ? null : (int) $valor;
                if ($nueva === ($actual === null ? null : (int) $actual)) {
                    continue;
                }
                $nueva === null ? Recuperacion::where('matriculado_id', $id)->delete() : Recuperacion::updateOrCreate(['matriculado_id' => $id], ['nota' => $nueva]);
                $cambios++;
            }
            if ($cambios) {
                $this->auditoria->registrar('guardar_recuperacion', $asignacion, "{$asignacion->descripcion()}: {$cambios} nota(s) de recuperación");
            }

            return $cambios;
        });
    }

    /** Genera el acta de recuperación (por aprobar) con quienes rindieron la evaluación. */
    public function cerrar(Asignacion $asignacion, User $docente): Acta
    {
        $this->exigirAbierta($asignacion);
        $this->actas->exigirSinActasPendientes($asignacion, 'cerrar la recuperación');
        $notas = $this->notas($asignacion);
        if ($notas === []) {
            throw new ReglaNegocioException('Registre al menos una nota de recuperación antes de cerrar.');
        }
        $filas = Matriculado::with('estudiante')->findMany(array_keys($notas))
            ->sortBy(fn ($m) => $m->estudiante->apellidos.' '.$m->estudiante->nombres)
            ->map(fn ($m) => $this->actas->fila($m, $notas[$m->id]))->values()->all();

        $acta = $this->actas->crear($asignacion, TipoActa::RECUPERACION, $filas, $docente);
        $this->auditoria->registrar('cerrar_recuperacion', $asignacion, "{$asignacion->descripcion()}: acta {$acta->codigo} por aprobar");

        return $acta;
    }

    /** La recuperación se trabaja con el acta regular aprobada, el período activo y sin acta de recuperación en curso. */
    public function abierta(Asignacion $asignacion): bool
    {
        $asignacion->loadMissing('periodo');

        return in_array($asignacion->estado, [EstadoAsignacion::APROBADA, EstadoAsignacion::ENVIADA], true)
            && $asignacion->periodo->estaActivo()
            && $this->actaRecuperacion($asignacion) === null
            && $this->elegibles($asignacion)->isNotEmpty();
    }

    private function exigirAbierta(Asignacion $asignacion): void
    {
        if (! $this->abierta($asignacion)) {
            throw new ReglaNegocioException('La recuperación de este curso no está abierta (hace falta el acta regular aprobada y que no haya un acta de recuperación en curso).');
        }
    }
}

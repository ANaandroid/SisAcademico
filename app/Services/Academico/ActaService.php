<?php

namespace App\Services\Academico;

use App\Enums\CondicionNota;
use App\Enums\EstadoActa;
use App\Enums\EstadoAsignacion;
use App\Enums\TipoActa;
use App\Exceptions\ReglaNegocioException;
use App\Mail\Aviso;
use App\Models\Acta;
use App\Models\Asignacion;
use App\Models\Matriculado;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\Integracion\SincronizacionService;
use App\Services\NotificacionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** RF-A14 y RA-06: el docente cierra las notas (acta en borrador); el jefe la aprueba u observa. */
class ActaService
{
    public function __construct(private AuditoriaService $auditoria, private CalculoNotasService $calculo, private SincronizacionService $sincronizacion) {}

    /**
     * Lo que impide cerrar las notas (vacío = se puede cerrar).
     *
     * @return list<string>
     */
    public function problemasDeCierre(Asignacion $asignacion): array
    {
        $problemas = [];
        $estudiantes = $asignacion->estudiantes();
        if ($estudiantes->isEmpty()) {
            $problemas[] = 'El curso no tiene estudiantes.';
        }
        $pesos = (int) $asignacion->evaluaciones()->sum('peso');
        if ($pesos !== 100) {
            $problemas[] = "Los pesos de las evaluaciones suman {$pesos} %; deben sumar 100 %.";
        }
        $resultados = $this->calculo->calcular($asignacion);
        $pendientes = $estudiantes->filter(fn ($m) => $resultados[$m->id]->condicion === CondicionNota::PENDIENTE);
        if ($pesos === 100 && $pendientes->isNotEmpty()) {
            $problemas[] = 'Faltan notas de '.$pendientes->count().' estudiante(s): '.$pendientes->take(5)->map(fn ($m) => $m->estudiante->nombreCompleto())->implode('; ').($pendientes->count() > 5 ? '…' : '').'.';
        }

        return $problemas;
    }

    /** El docente cierra las notas: se toma la foto del registro y queda el acta regular por aprobar. */
    public function cerrarNotas(Asignacion $asignacion, User $docente): Acta
    {
        $asignacion->loadMissing(['periodo', 'curso']);
        if (! $asignacion->estaAbierta()) {
            throw new ReglaNegocioException('Las notas de este curso ya están cerradas.');
        }
        // Fase 7.6: el acta sale con la lista de Matrícula de este momento (altas y retiros de última hora).
        try {
            $this->sincronizacion->sincronizarCurso($asignacion, $docente);
        } catch (ReglaNegocioException $e) {
            throw new ReglaNegocioException('No se pudo actualizar la lista de estudiantes desde el Sistema de Matrículas antes de cerrar, así que las notas siguen abiertas. '
                .$e->getMessage().' Inténtelo de nuevo en unos minutos.');
        }
        if ($problemas = $this->problemasDeCierre($asignacion)) {
            throw new ReglaNegocioException('No se pueden cerrar las notas: '.implode(' ', $problemas));
        }

        $resultados = $this->calculo->calcular($asignacion);
        $notas = $asignacion->estudiantes()->map(fn ($m) => $this->fila($m, $resultados[$m->id]->notaFinal, $resultados[$m->id]))->values()->all();

        return DB::transaction(function () use ($asignacion, $docente, $notas) {
            $acta = $this->crear($asignacion, TipoActa::REGULAR, $notas, $docente);
            $asignacion->update(['estado' => EstadoAsignacion::CERRADA]);
            $this->auditoria->registrar('cerrar_notas', $asignacion, "{$asignacion->descripcion()}: acta {$acta->codigo} por aprobar");

            return $acta;
        });
    }

    public function aprobar(Acta $acta, User $jefe): Acta
    {
        $this->exigirBorrador($acta);
        DB::transaction(function () use ($acta, $jefe) {
            $acta->update(['estado' => EstadoActa::APROBADA, 'revisada_por' => $jefe->id, 'revisada_en' => now(), 'observacion' => null]);
            if ($acta->tipo === TipoActa::REGULAR) {
                $acta->asignacion->update(['estado' => EstadoAsignacion::APROBADA]);
            }
            $this->auditoria->registrar('aprobar_acta', $acta->asignacion, "Acta {$acta->codigo}");
        });

        return $acta;
    }

    /** El jefe la observa: el docente corrige y vuelve a cerrar (se genera otra acta con código nuevo). */
    public function observar(Acta $acta, User $jefe, string $observacion): Acta
    {
        $this->exigirBorrador($acta);
        DB::transaction(function () use ($acta, $jefe, $observacion) {
            $acta->update(['estado' => EstadoActa::OBSERVADA, 'revisada_por' => $jefe->id, 'revisada_en' => now(), 'observacion' => $observacion]);
            if ($acta->tipo === TipoActa::REGULAR) {
                $acta->asignacion->update(['estado' => EstadoAsignacion::ABIERTA]);
            }
            $this->auditoria->registrar('observar_acta', $acta->asignacion, "Acta {$acta->codigo}: {$observacion}");
        });
        $this->avisarDocente($acta, "La Unidad Académica observó el acta {$acta->codigo}.", ['Observación: '.$observacion, 'Corrija el registro y vuelva a cerrar las notas.']);

        return $acta;
    }

    /**
     * Nota vigente de cada estudiante: la de la última acta aprobada o enviada (regular → recuperación → rectificatorias).
     *
     * @return array<int, array<string, mixed>> matriculado_id => fila
     */
    public function vigentes(Asignacion $asignacion): array
    {
        $vigentes = [];
        $asignacion->actas()->reorder('id')->whereIn('estado', [EstadoActa::APROBADA->value, EstadoActa::ENVIADA->value])->get()
            ->each(function (Acta $acta) use (&$vigentes) {
                foreach ($acta->notas as $fila) {
                    $vigentes[$fila['matriculado_id']] = $fila + ['acta' => $acta->codigo];
                }
            });
        uasort($vigentes, fn ($a, $b) => strcmp($a['apellidos'].' '.$a['nombres'], $b['apellidos'].' '.$b['nombres']));

        return $vigentes;
    }

    /**
     * Las actas llegan a Matrícula en el orden en que se emiten. Mientras una acta aprobada del curso no se haya
     * enviado (o una esté por aprobar), no se emite otra encima: si no, la nueva podría llegar antes que la vieja.
     */
    public function exigirSinActasPendientes(Asignacion $asignacion, string $accion): void
    {
        $pendiente = $asignacion->actas()->reorder('id')->whereIn('estado', [EstadoActa::BORRADOR->value, EstadoActa::APROBADA->value])->get()
            ->first(fn (Acta $a) => $a->estado === EstadoActa::BORRADOR || $a->pendienteDeEnvio());
        if ($pendiente) {
            throw new ReglaNegocioException("No se puede {$accion}: el acta {$pendiente->codigo} está «{$pendiente->estado->label()}»"
                .($pendiente->estado === EstadoActa::APROBADA ? ' y aún no llega al Sistema de Matrículas. Envíela primero.' : '. Primero debe aprobarse u observarse.'));
        }
    }

    /**
     * RA-06: corrección posterior, solo el jefe y con motivo. Va solo con las notas que cambian y queda aprobada
     * (la firma quien la hace); luego se envía a Matrícula, que no deja que un acta anterior la pise.
     *
     * @param  array<int|string, mixed>  $notas  matriculado_id => nota nueva (vacío = sin cambio)
     */
    public function rectificar(Asignacion $asignacion, User $jefe, array $notas, string $motivo): Acta
    {
        $this->exigirSinActasPendientes($asignacion, 'rectificar');
        $vigentes = $this->vigentes($asignacion);
        if ($vigentes === []) {
            throw new ReglaNegocioException('Solo se rectifica un curso con el acta aprobada.');
        }
        $cambios = [];
        foreach ($notas as $id => $valor) {
            if (! isset($vigentes[(int) $id])) {
                throw new ReglaNegocioException('Solo se rectifican notas de estudiantes que figuran en las actas del curso.');
            }
            if ($valor !== null && $valor !== '' && (int) $valor !== (int) $vigentes[(int) $id]['nota']) {
                $cambios[(int) $id] = (int) $valor;
            }
        }
        if ($cambios === []) {
            throw new ReglaNegocioException('No cambió ninguna nota: no hay nada que rectificar.');
        }

        $matriculados = Matriculado::with('estudiante')->findMany(array_keys($cambios))->keyBy('id');
        $filas = collect($cambios)->map(fn ($nota, $id) => $this->fila($matriculados[$id], $nota))->sortBy(fn ($f) => $f['apellidos'].' '.$f['nombres'])->values()->all();
        $detalle = collect($cambios)->map(fn ($nota, $id) => $vigentes[$id]['dni'].': '.$vigentes[$id]['nota'].' → '.$nota)->implode(', ');

        $acta = DB::transaction(function () use ($asignacion, $jefe, $filas, $motivo, $detalle) {
            $acta = $this->crear($asignacion, TipoActa::RECTIFICATORIA, $filas, $jefe, EstadoActa::APROBADA, $motivo);
            $this->auditoria->registrar('rectificar_acta', $asignacion, "Acta {$acta->codigo} ({$detalle}). Motivo: {$motivo}");

            return $acta;
        });
        $this->avisarDocente($acta, "La Unidad Académica emitió el acta rectificatoria {$acta->codigo} de su curso.", ['Cambios: '.$detalle.'.', 'Motivo: '.$motivo]);

        return $acta;
    }

    /** @param  list<array<string, mixed>>  $notas */
    public function crear(Asignacion $asignacion, TipoActa $tipo, array $notas, User $autor, EstadoActa $estado = EstadoActa::BORRADOR, ?string $motivo = null): Acta
    {
        return Acta::create([
            'asignacion_id' => $asignacion->id, 'codigo' => $this->codigo($asignacion, $tipo), 'tipo' => $tipo, 'estado' => $estado,
            'notas' => $notas, 'motivo' => $motivo, 'generada_por' => $autor->id,
        ] + ($estado === EstadoActa::APROBADA ? ['revisada_por' => $autor->id, 'revisada_en' => now()] : []));
    }

    /** ACTA-<período>-<curso en Matrícula o L+id local>-<sección>-<R|REC|RECT><n>: único y aceptado por la API (A-Z, 0-9, guiones). */
    public function codigo(Asignacion $asignacion, TipoActa $tipo): string
    {
        $asignacion->loadMissing(['periodo', 'curso']);
        $curso = $asignacion->curso->ref_id ?? 'L'.$asignacion->curso->id;
        $n = Acta::where('asignacion_id', $asignacion->id)->where('tipo', $tipo->value)->count() + 1;

        return strtoupper("ACTA-{$asignacion->periodo->nombre}-{$curso}-{$asignacion->seccion}-{$tipo->sufijo()}{$n}");
    }

    /** Fila de la foto del acta. */
    public function fila(Matriculado $matriculado, int $nota, ?ResultadoNota $resultado = null): array
    {
        $aprobatoria = (int) config('academico.reglas.nota_aprobatoria');
        $condicion = $resultado?->condicion === CondicionNota::DPI ? CondicionNota::DPI : ($nota >= $aprobatoria ? CondicionNota::APROBADO : CondicionNota::DESAPROBADO);

        return [
            'matriculado_id' => $matriculado->id, 'dni' => $matriculado->estudiante->dni,
            'apellidos' => $matriculado->estudiante->apellidos, 'nombres' => $matriculado->estudiante->nombres,
            'nota' => $nota, 'condicion' => $condicion->value,
            'inasistencia' => $resultado?->inasistencia, 'recupera' => (bool) $resultado?->puedeRecuperar,
        ];
    }

    private function exigirBorrador(Acta $acta): void
    {
        if ($acta->estado !== EstadoActa::BORRADOR) {
            throw new ReglaNegocioException("El acta {$acta->codigo} está «{$acta->estado->label()}»: ya fue revisada.");
        }
    }

    /** @param  list<string>  $lineas */
    private function avisarDocente(Acta $acta, string $primera, array $lineas): void
    {
        $docente = $acta->asignacion->docente()->with('user')->first();
        try {
            NotificacionService::enviar($docente->user->email, new Aviso('Acta '.$acta->codigo, $docente->nombreCompleto(), [$primera, ...$lineas], route('actas.curso', $acta->asignacion_id), 'Ver el curso'));
        } catch (\Throwable $e) {
            Log::error('No se pudo avisar al docente sobre el acta', ['acta' => $acta->id, 'error' => $e->getMessage()]);
        }
    }
}

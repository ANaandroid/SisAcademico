<?php

namespace App\Services\Integracion;

use App\Enums\EstadoPeriodo;
use App\Enums\OrigenDato;
use App\Exceptions\MatriculaApiException;
use App\Exceptions\ReglaNegocioException;
use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\Sincronizacion;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * RF-A03: importa del Sistema de Matrículas (dueño de los datos) programas, períodos, cursos y los
 * matriculados del período activo. Es idempotente: repetirla no duplica nada.
 *  - Empareja por ref_id; si no hay, adopta el registro local equivalente (mismo nombre, DNI o curso).
 *  - Primero descarga todo y luego escribe en una sola transacción: si algo falla, no queda a medias.
 *  - Quien ya no figura como matriculado queda «no vigente» (no se borra: puede tener asistencia o notas).
 */
class SincronizacionService
{
    private Carbon $ahora;

    /** @var array<string, array<string, int>> */
    private array $resumen = [];

    /** @var array<int, Estudiante> ref_id => estudiante ya guardado en esta sincronización */
    private array $estudiantes = [];

    public function __construct(private MatriculaApiClient $api, private AuditoriaService $auditoria) {}

    /** @param string|null $periodo nombre de un período concreto (p. ej. «2026-1»); por defecto los activos */
    public function sincronizar(?User $usuario = null, ?string $periodo = null): Sincronizacion
    {
        $candado = Cache::lock('academico:sincronizacion', 600);
        if (! $candado->get()) {
            throw new ReglaNegocioException('Ya hay una sincronización en curso. Espere a que termine.');
        }

        $registro = Sincronizacion::create(['user_id' => $usuario?->id, 'estado' => 'error', 'iniciada_en' => now()]);
        try {
            $this->ahora = now();
            $this->resumen = [];
            $this->estudiantes = [];

            // 1) Descargar todo
            $programas = $this->api->programas();
            $periodos = $this->api->periodos();
            $cursos = $this->api->cursos();
            $elegidos = collect($periodos)->filter(fn ($p) => $periodo ? $p['nombre'] === $periodo : $p['estado'] === EstadoPeriodo::ACTIVO->value);
            if ($periodo && $elegidos->isEmpty()) {
                throw new ReglaNegocioException("El período «{$periodo}» no existe en el Sistema de Matrículas.");
            }
            $matriculados = $elegidos->mapWithKeys(fn ($p) => [$p['id'] => $this->api->matriculados($p['id'])])->all();

            // 2) Escribir
            DB::transaction(function () use ($programas, $periodos, $cursos, $matriculados) {
                $mapaProgramas = $this->programas($programas);
                $mapaPeriodos = $this->periodos($periodos);
                $mapaCursos = $this->cursos($cursos, $mapaProgramas);
                foreach ($matriculados as $periodoRef => $filas) {
                    $this->matriculados($mapaPeriodos[$periodoRef], $filas, $mapaCursos, $mapaProgramas);
                }
            });

            $this->resumen['periodos_con_matriculados'] = collect($periodos)->whereIn('id', array_keys($matriculados))->pluck('nombre')->all();
            $registro->update(['estado' => 'ok', 'resumen' => $this->resumen, 'terminada_en' => now()]);
            $this->auditoria->registrar('sincronizar', $registro, $this->texto($this->resumen), $usuario);

            return $registro;
        } catch (Throwable $e) {
            $mensaje = $e instanceof ReglaNegocioException ? $e->getMessage() : 'Error inesperado: '.$e->getMessage();
            $registro->update(['error' => mb_strimwidth($mensaje, 0, 1000), 'terminada_en' => now()]);
            $this->auditoria->registrar('sincronizar_error', $registro, mb_strimwidth($mensaje, 0, 250), $usuario);
            if ($e instanceof MatriculaApiException || $e instanceof ReglaNegocioException) {
                throw $e;
            }
            report($e);
            throw new ReglaNegocioException('La sincronización falló y no se cambió nada. Detalle en el historial.');
        } finally {
            $candado->release();
        }
    }

    /** Texto corto para la auditoría y los mensajes: «programas 1 nuevos · cursos 3 actualizados · …». */
    public function texto(array $resumen): string
    {
        $partes = [];
        foreach ($resumen as $entidad => $conteo) {
            if (! is_array($conteo) || array_is_list($conteo)) {
                continue;
            }
            $cifras = collect($conteo)->filter()->map(fn ($n, $k) => "{$n} {$k}")->implode(', ');
            $partes[] = $entidad.': '.($cifras ?: 'sin cambios');
        }

        return implode(' · ', $partes);
    }

    /** @return array<int, int> ref_id => id local */
    private function programas(array $filas): array
    {
        $mapa = [];
        foreach ($filas as $f) {
            $modelo = $this->buscar(Programa::class, $f['id'], fn ($q) => $q->where('nombre', $f['nombre']));
            $this->guardar('programas', $modelo, $f['id'], [
                'nombre' => $f['nombre'], 'duracion_ciclos' => $f['duracion_ciclos'], 'activo' => $f['activo'],
            ]);
            $mapa[$f['id']] = $modelo->id;
        }

        return $mapa;
    }

    private function periodos(array $filas): array
    {
        $mapa = [];
        foreach ($filas as $f) {
            $modelo = $this->buscar(Periodo::class, $f['id'], fn ($q) => $q->where('nombre', $f['nombre']));
            $this->guardar('periodos', $modelo, $f['id'], [
                'nombre' => $f['nombre'], 'fecha_inicio' => $f['fecha_inicio'], 'fecha_fin' => $f['fecha_fin'], 'estado' => $f['estado'],
            ]);
            $mapa[$f['id']] = $modelo->id;
        }

        return $mapa;
    }

    private function cursos(array $filas, array $programas): array
    {
        $mapa = [];
        foreach ($filas as $f) {
            if (! isset($programas[$f['programa_id']])) {
                $this->contar('cursos', 'omitidos');

                continue;
            }
            $programaId = $programas[$f['programa_id']];
            $modelo = $this->buscar(Curso::class, $f['id'], fn ($q) => $q->where('programa_id', $programaId)->where('ciclo', $f['ciclo'])->where('nombre', $f['nombre']));
            $this->guardar('cursos', $modelo, $f['id'], [
                'programa_id' => $programaId, 'nombre' => $f['nombre'], 'ciclo' => $f['ciclo'],
                'creditos' => $f['creditos'], 'horas' => $f['horas'], 'activo' => $f['activo'],
            ]);
            $mapa[$f['id']] = $modelo->id;
        }

        return $mapa;
    }

    /**
     * Fase 7.6: actualiza solo la lista de un curso (padrón al día antes de cerrar las notas). No hace nada si el
     * curso o el período son locales o si la conexión no está configurada. Si Matrícula no responde, lanza la
     * excepción: quien la llama decide si sigue o no.
     *
     * @return array<string, array<string, int>> resumen
     */
    public function sincronizarCurso(Asignacion $asignacion, ?User $usuario = null): array
    {
        $asignacion->loadMissing('periodo', 'curso');
        if (! $asignacion->periodo->esDeMatricula() || ! $asignacion->curso->esDeMatricula() || ! $this->api->configurado()) {
            return [];
        }
        $filas = $this->api->matriculados($asignacion->periodo->ref_id, $asignacion->curso->ref_id);

        $candado = Cache::lock('academico:sincronizacion', 600);
        try {
            $candado->block(20);
        } catch (LockTimeoutException) {
            throw new ReglaNegocioException('Hay una sincronización completa en curso. Espere un momento e inténtelo de nuevo.');
        }
        try {
            $this->ahora = now();
            $this->resumen = [];
            $this->estudiantes = [];
            DB::transaction(fn () => $this->matriculados(
                $asignacion->periodo_id, $filas, [$asignacion->curso->ref_id => $asignacion->curso_id],
                Programa::whereNotNull('ref_id')->pluck('id', 'ref_id')->all(), $asignacion->curso_id,
            ));
            $cambios = collect($this->resumen)->flatMap(fn ($c) => collect($c)->except('sin cambios'))->sum();
            if ($cambios > 0) {
                $this->auditoria->registrar('sincronizar_curso', $asignacion, $asignacion->descripcion().': '.$this->texto($this->resumen), $usuario);
            }

            return $this->resumen;
        } finally {
            $candado->release();
        }
    }

    /** @param  int|null  $soloCurso  si se da, solo se marcan «no vigentes» los de ese curso */
    private function matriculados(int $periodoId, array $filas, array $cursos, array $programas, ?int $soloCurso = null): void
    {
        $vistos = [];
        foreach ($filas as $f) {
            $e = $f['estudiante'];
            if (! isset($cursos[$f['curso_id']], $programas[$e['programa_id']])) {
                $this->contar('matriculados', 'omitidos');

                continue;
            }
            // Un estudiante aparece una vez por curso: se guarda y se cuenta solo la primera vez.
            $estudiante = $this->estudiantes[$e['id']] ??= tap(
                $this->buscar(Estudiante::class, $e['id'], fn ($q) => $q->where('dni', $e['dni'])),
                fn (Estudiante $modelo) => $this->guardar('estudiantes', $modelo, $e['id'], [
                    'dni' => $e['dni'], 'nombres' => $e['nombres'], 'apellidos' => $e['apellidos'],
                    'programa_id' => $programas[$e['programa_id']], 'ciclo_actual' => $e['ciclo_actual'], 'estado' => $e['estado'],
                ]),
            );

            $matriculado = Matriculado::firstOrNew(['periodo_id' => $periodoId, 'curso_id' => $cursos[$f['curso_id']], 'estudiante_id' => $estudiante->id]);
            $this->guardar('matriculados', $matriculado, null, [
                'tipo' => $f['tipo'], 'ciclo_matricula' => $f['ciclo_matricula'], 'vigente' => true,
            ]);
            $vistos[] = $matriculado->id;
        }

        // Ya no figuran en Matrícula (matrícula anulada o curso retirado): quedan como no vigentes.
        $retirados = Matriculado::where('periodo_id', $periodoId)->where('origen', OrigenDato::MATRICULA->value)
            ->where('vigente', true)->whereNotIn('id', $vistos)
            ->when($soloCurso, fn ($q, $curso) => $q->where('curso_id', $curso))
            ->update(['vigente' => false, 'sincronizado_en' => $this->ahora, 'updated_at' => $this->ahora]);
        $this->contar('matriculados', 'no vigentes', $retirados);
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $clase
     * @return T
     */
    private function buscar(string $clase, int $refId, callable $equivalente): Model
    {
        return $clase::where('ref_id', $refId)->first()
            ?? $equivalente($clase::query()->whereNull('ref_id'))->first()
            ?? new $clase;
    }

    private function guardar(string $entidad, Model $modelo, ?int $refId, array $datos): void
    {
        $nuevo = ! $modelo->exists;
        $adoptado = $modelo->exists && $modelo->getAttribute('origen') === OrigenDato::LOCAL;
        $modelo->fill($datos + array_filter(['ref_id' => $refId]) + ['origen' => OrigenDato::MATRICULA]);
        $cambio = $modelo->isDirty();
        $modelo->sincronizado_en = $this->ahora;
        $modelo->save();

        $this->contar($entidad, match (true) {
            $nuevo => 'nuevos',
            $adoptado => 'vinculados',
            $cambio => 'actualizados',
            default => 'sin cambios',
        });
    }

    private function contar(string $entidad, string $tipo, int $n = 1): void
    {
        $this->resumen[$entidad] ??= ['nuevos' => 0, 'actualizados' => 0, 'vinculados' => 0, 'sin cambios' => 0];
        $this->resumen[$entidad][$tipo] = ($this->resumen[$entidad][$tipo] ?? 0) + $n;
    }
}

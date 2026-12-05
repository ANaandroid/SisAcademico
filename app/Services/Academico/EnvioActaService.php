<?php

namespace App\Services\Academico;

use App\Enums\EstadoActa;
use App\Enums\EstadoAsignacion;
use App\Enums\TipoActa;
use App\Exceptions\MatriculaApiException;
use App\Exceptions\ReglaNegocioException;
use App\Models\Acta;
use App\Services\AuditoriaService;
use App\Services\Integracion\MatriculaApiClient;
use Illuminate\Support\Facades\Cache;

/**
 * RA-06: envía el acta aprobada a Matrícula (POST /api/v1/actas). Es idempotente: Matrícula reconoce el mismo
 * código con las mismas notas y responde «repetida», así que reintentar tras un corte no duplica nada.
 */
class EnvioActaService
{
    public function __construct(private MatriculaApiClient $api, private AuditoriaService $auditoria) {}

    public function enviar(Acta $acta): Acta
    {
        if ($acta->estado === EstadoActa::ENVIADA) {
            return $acta;
        }
        if ($acta->estado !== EstadoActa::APROBADA) {
            throw new ReglaNegocioException('Solo se envían actas aprobadas por la Unidad Académica.');
        }
        if (! $acta->esEnviable()) {
            throw new ReglaNegocioException('Este curso o período es local (registrado sin conexión): el acta no se envía al Sistema de Matrículas.');
        }
        // En orden: un acta anterior del mismo curso que no llegó a Matrícula va primero.
        $anterior = Acta::where('asignacion_id', $acta->asignacion_id)->where('id', '<', $acta->id)
            ->where('estado', EstadoActa::APROBADA->value)->orderBy('id')->first();
        if ($anterior) {
            throw new ReglaNegocioException("Primero debe enviarse el acta {$anterior->codigo}, que es anterior.");
        }
        $candado = Cache::lock("envio-acta-{$acta->id}", 60);
        if (! $candado->get()) {
            throw new ReglaNegocioException('El acta se está enviando en este momento. Espere un momento.');
        }

        try {
            $respuesta = $this->api->enviarActa($this->datos($acta));
            $acta->update([
                'estado' => EstadoActa::ENVIADA, 'enviada_en' => now(), 'intentos' => $acta->intentos + 1,
                'ultimo_error' => null, 'respuesta' => $respuesta['data'] ?? $respuesta,
            ]);
            if ($acta->tipo === TipoActa::REGULAR) {
                $acta->asignacion->update(['estado' => EstadoAsignacion::ENVIADA]);
            }
            $repetida = ($respuesta['data']['repetida'] ?? false) ? ' (Matrícula ya la tenía: no se duplicó)' : '';
            $this->auditoria->registrar('enviar_acta', $acta->asignacion, "Acta {$acta->codigo} enviada{$repetida}");

            return $acta;
        } catch (MatriculaApiException $e) {
            $error = $e->getMessage().$this->detalle($e->respuesta);
            $acta->update(['intentos' => $acta->intentos + 1, 'ultimo_error' => $error]);
            $this->auditoria->registrar('enviar_acta_error', $acta->asignacion, "Acta {$acta->codigo}: ".mb_strimwidth($error, 0, 200, '…'));
            throw new ReglaNegocioException("No se pudo enviar el acta {$acta->codigo}: {$error}");
        } finally {
            $candado->release();
        }
    }

    /**
     * Reintenta las actas aprobadas que no se pudieron enviar (comando programado).
     *
     * @return array{enviadas: int, errores: int}
     */
    public function reenviarPendientes(): array
    {
        $r = ['enviadas' => 0, 'errores' => 0];
        Acta::with('asignacion.periodo', 'asignacion.curso')->where('estado', EstadoActa::APROBADA->value)->orderBy('id')->get()
            ->filter(fn (Acta $a) => $a->esEnviable())
            ->each(function (Acta $acta) use (&$r) {
                try {
                    $this->enviar($acta);
                    $r['enviadas']++;
                } catch (ReglaNegocioException) {
                    $r['errores']++;
                }
            });

        return $r;
    }

    /** Lo que se manda a la API: solo DNI y nota (minimización de datos, Ley 29733). */
    public function datos(Acta $acta): array
    {
        $acta->loadMissing('asignacion.periodo', 'asignacion.curso');

        return [
            'codigo' => $acta->codigo,
            'periodo_id' => $acta->asignacion->periodo->ref_id,
            'curso_id' => $acta->asignacion->curso->ref_id,
            'tipo' => $acta->tipo->value,
            'notas' => array_map(fn ($f) => ['dni' => $f['dni'], 'nota' => $f['nota']], $acta->notas),
        ];
    }

    /** Detalle del rechazo 422 de Matrícula: «DNI 70000001: no tiene matrícula en el curso». */
    private function detalle(array $respuesta): string
    {
        $errores = collect($respuesta['errores'] ?? [])->map(fn ($e) => 'DNI '.($e['dni'] ?? '?').': '.($e['motivo'] ?? ''))->take(10);

        return $errores->isEmpty() ? '' : ' ('.$errores->implode('; ').')';
    }
}

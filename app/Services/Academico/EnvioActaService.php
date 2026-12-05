<?php

namespace App\Services\Academico;

use App\Enums\EstadoActa;
use App\Enums\EstadoAsignacion;
use App\Enums\Rol;
use App\Enums\TipoActa;
use App\Exceptions\MatriculaApiException;
use App\Exceptions\ReglaNegocioException;
use App\Mail\Aviso;
use App\Models\Acta;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\Integracion\MatriculaApiClient;
use App\Services\NotificacionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * RA-06: envía el acta aprobada a Matrícula (POST /api/v1/actas). Es idempotente: Matrícula reconoce el mismo
 * código con las mismas notas y responde «repetida», así que reintentar tras un corte no duplica nada.
 *
 * Fase 7.5: el cron no reintenta para siempre. Tras cada fallo espera 15, 30, 60… minutos (tope 6 h); al llegar
 * a max_intentos, o ante un 409 (Matrícula ya tiene un acta que no se puede reemplazar), el envío automático se
 * detiene y se avisa por correo al jefe académico y al administrador. El botón «Reintentar envío» sigue sirviendo.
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
                'proximo_intento_en' => null, 'detenida_en' => null,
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
            $intentos = $acta->intentos + 1;
            $detener = $intentos >= config('academico.matricula.max_intentos') || $e->estado === 409;
            $yaDetenida = $acta->detenida_en !== null;
            $acta->update([
                'intentos' => $intentos, 'ultimo_error' => $error,
                'proximo_intento_en' => $detener ? null : now()->addMinutes($this->espera($intentos)),
                'detenida_en' => $detener ? ($acta->detenida_en ?? now()) : null,
            ]);
            $this->auditoria->registrar('enviar_acta_error', $acta->asignacion, "Acta {$acta->codigo} (intento {$intentos}): ".mb_strimwidth($error, 0, 200, '…'));
            if ($detener && ! $yaDetenida) {
                $this->avisarDetenida($acta, $error);
            }
            throw new ReglaNegocioException("No se pudo enviar el acta {$acta->codigo}: {$error}");
        } finally {
            $candado->release();
        }
    }

    /**
     * Reintenta las actas aprobadas que no se pudieron enviar (comando programado). Solo las que ya cumplieron su
     * espera y no están detenidas. Un candado global evita que dos cron se pisen si uno tarda.
     *
     * @return array{enviadas: int, errores: int, en_espera: int, detenidas: int, ocupado: bool}
     */
    public function reenviarPendientes(): array
    {
        $r = ['enviadas' => 0, 'errores' => 0, 'en_espera' => 0, 'detenidas' => 0, 'ocupado' => false];
        $candado = Cache::lock('reenviar-actas', 900);
        if (! $candado->get()) {
            return ['ocupado' => true] + $r;
        }

        try {
            Acta::with('asignacion.periodo', 'asignacion.curso')->where('estado', EstadoActa::APROBADA->value)->orderBy('id')->get()
                ->filter(fn (Acta $a) => $a->esEnviable())
                ->each(function (Acta $acta) use (&$r) {
                    if ($acta->detenida_en) {
                        $r['detenidas']++;

                        return;
                    }
                    if ($acta->proximo_intento_en?->isFuture()) {
                        $r['en_espera']++;

                        return;
                    }
                    try {
                        $this->enviar($acta);
                        $r['enviadas']++;
                    } catch (ReglaNegocioException) {
                        $r['errores']++;
                    }
                });
        } finally {
            $candado->release();
        }

        return $r;
    }

    /** Minutos de espera tras el fallo número $intentos: 15, 30, 60, 120… con tope. */
    public function espera(int $intentos): int
    {
        $base = (int) config('academico.matricula.reintento_minutos');

        return (int) min($base * 2 ** max(0, $intentos - 1), (int) config('academico.matricula.reintento_max_minutos'));
    }

    /** Correo al jefe académico y a los administradores activos: el acta no llegará sola. */
    private function avisarDetenida(Acta $acta, string $error): void
    {
        $this->auditoria->registrar('acta_detenida', $acta->asignacion, "Acta {$acta->codigo}: envío automático detenido tras {$acta->intentos} intento(s)");
        $lineas = [
            "El acta {$acta->codigo} ({$acta->asignacion->curso->nombre}) no llegó al Sistema de Matrículas tras {$acta->intentos} intento(s). El envío automático se detuvo.",
            'Último error: '.mb_strimwidth($error, 0, 400, '…'),
            'Corrija la causa (token, red o datos en Matrícula) y use «Reintentar envío» en la lista de actas.',
        ];
        User::whereIn('role', [Rol::JEFE_ACADEMICO->value, Rol::ADMIN->value])->where('estado', true)->get()
            ->each(function (User $u) use ($acta, $lineas) {
                try {
                    NotificacionService::enviar($u->email, new Aviso('Acta sin enviar: '.$acta->codigo, $u->name, $lineas, route('actas.index'), 'Ver actas'));
                } catch (\Throwable $e) {
                    Log::error('No se pudo avisar del acta detenida', ['acta' => $acta->id, 'error' => $e->getMessage()]);
                }
            });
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

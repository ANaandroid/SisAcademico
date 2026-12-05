<?php

namespace App\Console\Commands;

use App\Services\Academico\EnvioActaService;
use Illuminate\Console\Command;

/** RA-06 y Fase 7.5: reintenta, con espera creciente y límite, las actas aprobadas que no llegaron a Matrícula (cada 15 minutos). */
class ReenviarActas extends Command
{
    protected $signature = 'academico:reenviar-actas';

    protected $description = 'Reintenta enviar al Sistema de Matrículas las actas aprobadas pendientes';

    public function handle(EnvioActaService $servicio): int
    {
        $r = $servicio->reenviarPendientes();
        if ($r['ocupado']) {
            $this->warn('Otro reenvío sigue en curso: no se hizo nada.');

            return self::SUCCESS;
        }
        $this->info("Actas enviadas: {$r['enviadas']} · con error: {$r['errores']} · esperando su turno: {$r['en_espera']} · detenidas: {$r['detenidas']}");

        return $r['errores'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}

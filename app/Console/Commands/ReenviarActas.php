<?php

namespace App\Console\Commands;

use App\Services\Academico\EnvioActaService;
use Illuminate\Console\Command;

/** RA-06: reintenta el envío de las actas aprobadas que no llegaron a Matrícula (programado cada 15 minutos). */
class ReenviarActas extends Command
{
    protected $signature = 'academico:reenviar-actas';

    protected $description = 'Reintenta enviar al Sistema de Matrículas las actas aprobadas pendientes';

    public function handle(EnvioActaService $servicio): int
    {
        $r = $servicio->reenviarPendientes();
        $this->info("Actas enviadas: {$r['enviadas']} · con error: {$r['errores']}");

        return $r['errores'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}

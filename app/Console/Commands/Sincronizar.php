<?php

namespace App\Console\Commands;

use App\Exceptions\ReglaNegocioException;
use App\Services\Integracion\SincronizacionService;
use Illuminate\Console\Command;

/** RF-A03: importa catálogos y matriculados del Sistema de Matrículas. Se programa a diario (routes/console.php). */
class Sincronizar extends Command
{
    protected $signature = 'academico:sincronizar {--periodo= : Nombre del período (p. ej. 2026-1); por defecto el activo}';

    protected $description = 'Importa programas, períodos, cursos y matriculados del Sistema de Matrículas';

    public function handle(SincronizacionService $servicio): int
    {
        try {
            $registro = $servicio->sincronizar(null, $this->option('periodo') ?: null);
        } catch (ReglaNegocioException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Sincronización terminada.');
        $this->line($servicio->texto($registro->resumen));

        return self::SUCCESS;
    }
}

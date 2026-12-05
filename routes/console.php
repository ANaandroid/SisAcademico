<?php

use App\Mail\Aviso;
use App\Services\RespaldoService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

// RF-A03: importación desde el Sistema de Matrículas: diaria, o cada SINCRONIZAR_CADA_HORAS horas durante la matrícula (7.6).
$cadaHoras = (int) config('academico.matricula.sincronizar_cada_horas');
$sincronizar = Schedule::command('academico:sincronizar')->withoutOverlapping()->onOneServer();
$cadaHoras > 0 && $cadaHoras < 24 ? $sincronizar->cron("30 */{$cadaHoras} * * *") : $sincronizar->dailyAt('05:30');

// RA-06: las actas aprobadas que no se pudieron enviar (Matrícula caída, sin red) se reintentan solas.
Schedule::command('academico:reenviar-actas')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();

// Fase 7.4: respaldo diario.
Schedule::command('respaldo:crear')->dailyAt('02:15')->withoutOverlapping()->onOneServer();

// Fase 7.4: respaldo diario de la BD (.sql.gz) y los sílabos (.zip), rotación y copia por correo.
// Si falla, avisa por correo a RESPALDO_CORREO (además del log) y termina con código 1.
Artisan::command('respaldo:crear {--sin-archivos : Solo la base de datos} {--sin-correo : No enviar la copia por correo}', function (RespaldoService $respaldos) {
    $destino = config('academico.respaldos.correo');
    try {
        $bd = $respaldos->respaldarBaseDeDatos();
        $this->info('BD: '.basename($bd).' ('.number_format(filesize($bd) / 1024, 1).' KB)');

        if (! $this->option('sin-archivos')) {
            $zip = $respaldos->respaldarArchivos();
            $this->info($zip ? 'Archivos: '.basename($zip).' ('.number_format(filesize($zip) / 1024, 1).' KB)' : 'Archivos: no hay sílabos que respaldar.');
        }

        if ($destino && ! $this->option('sin-correo')) {
            $enviado = $respaldos->enviarPorCorreo($bd, $destino, config('academico.respaldos.correo_max_mb'));
            $this->info($enviado ? 'Copia de la BD enviada a '.$destino : 'La BD supera el tamaño máximo: no se envió por correo.');
        }

        $this->info('Rotación: '.$respaldos->rotar(config('academico.respaldos.conservar')).' respaldo(s) antiguo(s) borrado(s).');
    } catch (Throwable $e) {
        Log::error('Falló el respaldo automático', ['error' => $e->getMessage()]);
        $this->error('ERROR: '.$e->getMessage());
        if ($destino) {
            try {
                Mail::to($destino)->send(new Aviso('FALLÓ el respaldo del Sistema Académico', 'Administrador', [
                    'El respaldo automático del '.now()->format('d/m/Y H:i').' no se pudo crear.',
                    'Error: '.mb_strimwidth($e->getMessage(), 0, 300, '…'),
                    'Revise el espacio en disco y el log (storage/logs) del servidor.',
                ]));
            } catch (Throwable $correo) {
                Log::error('Tampoco se pudo avisar por correo del respaldo fallido', ['error' => $correo->getMessage()]);
            }
        }

        return 1;
    }
})->purpose('Respalda la base de datos y los sílabos');

// Fase 7.4: prueba de restauración en una base aparte (RESPALDO_PRUEBA_DB_*), nunca en la de producción.
Artisan::command('respaldo:probar {archivo? : Ruta del .sql.gz; por defecto el respaldo más reciente} {--conservar : No vaciar la base de prueba al terminar}', function (RespaldoService $respaldos) {
    $ruta = $this->argument('archivo') ?? $respaldos->ultimo();
    if (! $ruta || ! is_file($ruta)) {
        $this->error('No hay respaldo que probar. Cree uno con «php artisan respaldo:crear» o indique la ruta.');

        return 1;
    }

    try {
        $r = $respaldos->probarRestauracion($ruta, (bool) $this->option('conservar'));
    } catch (Throwable $e) {
        $this->error('ERROR: '.$e->getMessage());

        return 1;
    }

    $this->info('Respaldo: '.basename($ruta));
    $this->table(['Tabla', 'En el respaldo', 'Restauradas', ''], collect($r['tablas'])->map(fn ($t, $tabla) => [
        $tabla, $t['esperadas'], $t['restauradas'] ?? 'falta la tabla', $t['esperadas'] === $t['restauradas'] ? 'OK' : 'DIFERENTE',
    ])->values());
    $this->line("Migraciones: {$r['migraciones']['restauradas']} restauradas de {$r['migraciones']['archivos']} archivos.");

    if (! $r['ok']) {
        $this->error('La restauración NO coincide con el respaldo. No confíe en este archivo.');

        return 1;
    }
    $this->info('Restauración comprobada: todas las tablas y migraciones coinciden.');
})->purpose('Restaura el respaldo en una base de prueba y comprueba que esté completo');

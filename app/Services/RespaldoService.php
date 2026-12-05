<?php

namespace App\Services;

use App\Mail\RespaldoBaseDatos;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

/**
 * Fase 7.4: respaldo diario de la base de datos (SQL comprimido) y de los sílabos (zip), adaptado del
 * Sistema de Matrículas. El volcado se hace en PHP, sin mysqldump (el hosting compartido no siempre deja
 * ejecutar binarios); el .sql.gz se restaura con phpMyAdmin → Importar o con «respaldo:probar».
 *
 * La cabecera del volcado lleva cuántas filas tenía cada tabla: así la prueba de restauración compara
 * contra el momento del respaldo y no contra la base en vivo, que sigue cambiando.
 */
class RespaldoService
{
    /** Tablas volátiles: se respalda su estructura pero no sus datos. */
    private const SIN_DATOS = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    private const FILAS_POR_INSERT = 200;

    public const CONEXION_PRUEBA = 'respaldo_prueba';

    public function directorio(): string
    {
        // Fuera de public/ y fuera de storage/app/private (no se respalda a sí mismo).
        $propio = config('academico.respaldos.directorio');

        return $propio ? base_path($propio) : storage_path('app/respaldos');
    }

    /** Crea bd-AAAAMMDD-HHMMSS.sql.gz y devuelve su ruta. */
    public function respaldarBaseDeDatos(): string
    {
        File::ensureDirectoryExists($this->directorio());
        $ruta = $this->directorio().'/bd-'.now()->format('Ymd-His').'.sql.gz';
        $gz = gzopen($ruta, 'wb6');
        if ($gz === false) {
            throw new RuntimeException('No se pudo crear '.$ruta);
        }

        try {
            $this->volcar(fn (string $sql) => gzwrite($gz, $sql));
        } catch (\Throwable $e) {
            gzclose($gz);
            File::delete($ruta); // un respaldo a medias no debe pasar por bueno

            throw $e;
        }
        gzclose($gz);

        return $ruta;
    }

    /** Crea archivos-AAAAMMDD-HHMMSS.zip con storage/app/private (sílabos). Null si no hay archivos. */
    public function respaldarArchivos(): ?string
    {
        $origen = storage_path('app/private');
        $archivos = File::isDirectory($origen) ? File::allFiles($origen) : [];
        if ($archivos === []) {
            return null;
        }

        File::ensureDirectoryExists($this->directorio());
        $ruta = $this->directorio().'/archivos-'.now()->format('Ymd-His').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear '.$ruta);
        }
        foreach ($archivos as $archivo) {
            $zip->addFile($archivo->getPathname(), $archivo->getRelativePathname());
        }
        $zip->close();

        return $ruta;
    }

    /** Borra los respaldos más antiguos y conserva los últimos $conservar de cada tipo. Devuelve cuántos borró. */
    public function rotar(int $conservar): int
    {
        $borrados = 0;
        foreach (['bd-*.sql.gz', 'archivos-*.zip'] as $patron) {
            $viejos = collect(File::glob($this->directorio().'/'.$patron))->sort()->reverse()->slice(max(1, $conservar));
            foreach ($viejos as $ruta) {
                File::delete($ruta);
                $borrados++;
            }
        }

        return $borrados;
    }

    /** El respaldo de la BD más reciente, o null. */
    public function ultimo(): ?string
    {
        return collect(File::glob($this->directorio().'/bd-*.sql.gz'))->sort()->last();
    }

    /** Copia fuera del servidor: envía el respaldo de la BD por correo si no supera el tamaño máximo. */
    public function enviarPorCorreo(string $ruta, string $destino, int $maxMb = 15): bool
    {
        if (filesize($ruta) > $maxMb * 1024 * 1024) {
            return false;
        }
        Mail::to($destino)->send(new RespaldoBaseDatos($ruta));

        return true;
    }

    /**
     * Prueba de restauración: carga el respaldo en la base RESPALDO_PRUEBA_DB_* (nunca en la de producción),
     * compara las filas de cada tabla con las de la cabecera y revisa que estén todas las migraciones.
     * Al terminar vacía la base de prueba (tiene datos personales), salvo con $conservar.
     *
     * @return array{tablas: array<string, array{esperadas: int, restauradas: int|null}>, migraciones: array{archivos: int, restauradas: int}, ok: bool}
     */
    public function probarRestauracion(string $ruta, bool $conservar = false): array
    {
        $this->exigirBaseDePrueba();
        $sql = $this->leer($ruta);
        if (! preg_match('/^-- Filas: (\{.*\})$/m', $sql, $m) || ! is_array($esperadas = json_decode($m[1], true))) {
            throw new RuntimeException('El archivo no es un respaldo de este sistema o es de una versión anterior (falta la línea «-- Filas:»).');
        }

        $prueba = DB::connection(self::CONEXION_PRUEBA);
        if ($prueba->getDriverName() !== DB::connection()->getDriverName()) {
            throw new RuntimeException('La base de prueba debe usar el mismo motor que la de producción ('.DB::connection()->getDriverName().').');
        }
        Schema::connection(self::CONEXION_PRUEBA)->dropAllTables();
        if ($prueba->getDriverName() === 'sqlite') {
            $prueba->statement('PRAGMA foreign_keys = OFF');
        }

        try {
            $prueba->unprepared($sql);

            $tablas = [];
            foreach ($esperadas as $tabla => $filas) {
                $tablas[$tabla] = ['esperadas' => (int) $filas, 'restauradas' => Schema::connection(self::CONEXION_PRUEBA)->hasTable($tabla) ? $prueba->table($tabla)->count() : null];
            }
            $migraciones = [
                'archivos' => count(File::glob(database_path('migrations/*.php'))),
                'restauradas' => Schema::connection(self::CONEXION_PRUEBA)->hasTable('migrations') ? $prueba->table('migrations')->count() : 0,
            ];
            Artisan::call('migrate:status', ['--database' => self::CONEXION_PRUEBA]);
        } finally {
            if (! $conservar) {
                Schema::connection(self::CONEXION_PRUEBA)->dropAllTables();
            }
        }

        $ok = collect($tablas)->every(fn ($t) => $t['esperadas'] === $t['restauradas']) && $migraciones['archivos'] === $migraciones['restauradas'];

        return compact('tablas', 'migraciones', 'ok');
    }

    /** La base de prueba existe y no es la de producción. */
    private function exigirBaseDePrueba(): void
    {
        $prueba = config('database.connections.'.self::CONEXION_PRUEBA);
        $principal = config('database.connections.'.config('database.default'));
        if (blank($prueba['database'] ?? null)) {
            throw new RuntimeException('Falta configurar la base de prueba: RESPALDO_PRUEBA_DB_DATABASE (y usuario y contraseña) en el .env.');
        }
        $misma = fn (string $clave) => (string) ($prueba[$clave] ?? '') === (string) ($principal[$clave] ?? '');
        if ($misma('database') && ($prueba['driver'] === 'sqlite' || ($misma('host') && $misma('port')))) {
            throw new RuntimeException('La base de prueba es la misma que la de producción: la restauración la borraría. Use otra base.');
        }
    }

    private function leer(string $ruta): string
    {
        $gz = @gzopen($ruta, 'rb');
        if ($gz === false) {
            throw new RuntimeException('No se pudo abrir '.$ruta);
        }
        $sql = '';
        while (! gzeof($gz)) {
            $sql .= gzread($gz, 1 << 20);
        }
        gzclose($gz);

        return $sql;
    }

    /** Escribe el volcado SQL completo mediante $escribir. */
    private function volcar(callable $escribir): void
    {
        $conexion = DB::connection();
        $driver = $conexion->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException('Motor de base de datos no soportado para respaldo: '.$driver);
        }
        $esMysql = $driver !== 'sqlite';
        $q = fn (string $nombre) => $esMysql ? '`'.str_replace('`', '``', $nombre).'`' : '"'.str_replace('"', '""', $nombre).'"';

        $tablas = $this->tablas($driver);
        // Las filas se cuentan y se vuelcan dentro de la misma transacción: la foto es coherente.
        $conexion->transaction(function () use ($conexion, $tablas, $esMysql, $q, $escribir) {
            $filas = collect($tablas)->reject(fn ($t) => in_array($t, self::SIN_DATOS, true))
                ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();

            $escribir('-- Respaldo del Sistema Académico IESTP-ESPINAR'."\n"
                .'-- Base de datos: '.$conexion->getDatabaseName().' · '.now()->toDateTimeString()."\n"
                .'-- Filas: '.json_encode($filas)."\n\n");
            $escribir($esMysql ? "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n" : '');

            foreach ($tablas as $tabla) {
                $crear = $esMysql
                    ? DB::selectOne('SHOW CREATE TABLE '.$q($tabla))->{'Create Table'}
                    : DB::selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $tabla])->sql;
                $escribir('DROP TABLE IF EXISTS '.$q($tabla).";\n".$crear.";\n\n");
                if (! in_array($tabla, self::SIN_DATOS, true)) {
                    $this->volcarDatos($tabla, $q, $escribir);
                }
            }

            $escribir($esMysql ? "SET FOREIGN_KEY_CHECKS=1;\n" : '');
        });
    }

    /** @return list<string> */
    private function tablas(string $driver): array
    {
        if ($driver === 'sqlite') {
            return collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))
                ->pluck('name')->all();
        }

        return collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn ($fila) => array_values((array) $fila)[0])->sort()->values()->all();
    }

    private function volcarDatos(string $tabla, callable $q, callable $escribir): void
    {
        $pdo = DB::connection()->getPdo();
        $lote = [];
        $columnas = null;
        $vaciar = function () use (&$lote, &$columnas, $tabla, $q, $escribir) {
            if ($lote !== []) {
                $escribir('INSERT INTO '.$q($tabla).' ('.implode(', ', array_map($q, $columnas)).") VALUES\n"
                    .implode(",\n", $lote).";\n");
                $lote = [];
            }
        };

        // cursor(): lee fila por fila sin cargar la tabla completa en memoria.
        foreach (DB::table($tabla)->cursor() as $fila) {
            $fila = (array) $fila;
            $columnas ??= array_keys($fila);
            $lote[] = '('.implode(', ', array_map(fn ($v) => match (true) {
                $v === null => 'NULL',
                is_int($v), is_float($v) => (string) $v,
                is_bool($v) => $v ? '1' : '0',
                default => $pdo->quote((string) $v),
            }, $fila)).')';
            if (count($lote) >= self::FILAS_POR_INSERT) {
                $vaciar();
            }
        }
        $vaciar();
        $escribir("\n");
    }
}

<?php

// Prueba de punta a punta (Fase 7.8) en MariaDB staging: Académico → API real de Matrícula en 127.0.0.1:8000.
// NUNCA contra producción: aborta si la base no es staging_academico. Procedimiento completo en
// docs/TAREAS_SISTEMA_ACADEMICO.md (bitácora 7.8, parte 2). Resumen:
//   1. Matrícula: variables DB_* de staging_matriculas → migrate:fresh --seed → confirmar la matrícula pagada
//      (DNI 70000004) → integracion:token → config:cache → php -S 127.0.0.1:8000 desde public/.
//   2. Académico: DB_* de staging_academico, MATRICULA_API_URL/TOKEN → migrate:fresh --seed → config:cache.
//   3. php scripts/prueba-punta-a-punta.php (desde sistema-academico).
//   4. Al terminar: config:clear en los dos sistemas (si no, seguirán usando staging).

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Enums\EstadoActa;
use App\Enums\Rol;
use App\Exceptions\MatriculaApiException;
use App\Models\Acta;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\User;
use App\Services\Academico\ActaService;
use App\Services\Academico\AsignacionService;
use App\Services\Academico\CalificacionService;
use App\Services\Academico\EnvioActaService;
use App\Services\Academico\EvaluacionService;
use App\Services\Integracion\MatriculaApiClient;
use App\Services\Integracion\SincronizacionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$ok = 0;
$fallas = 0;
function paso(string $texto, bool $bien, string $detalle = ''): void
{
    global $ok, $fallas;
    $bien ? $ok++ : $fallas++;
    echo ($bien ? '[OK]    ' : '[FALLA] ').$texto.($detalle !== '' ? " · {$detalle}" : '').PHP_EOL;
}

if (DB::connection()->getDatabaseName() !== 'staging_academico') {
    exit("ABORTADO: la base no es staging_academico\n");
}

// 1. Sincronizar
$s = app(SincronizacionService::class)->sincronizar();
$activo = Periodo::where('estado', 'activo')->firstOrFail();
$matriculados = Matriculado::where('periodo_id', $activo->id)->vigentes()->count();
paso('Sincronización completa desde la API real', $s->estado === 'ok' && $matriculados === 6, "período {$activo->nombre}, {$matriculados} matriculados");

// 2. Asignar un curso de la estudiante a una docente
$m = Matriculado::with('curso')->where('periodo_id', $activo->id)->vigentes()->orderBy('curso_id')->firstOrFail();
$curso = $m->curso;
$docente = Docente::orderBy('id')->firstOrFail();
$asig = app(AsignacionService::class)->asignar($activo, $curso, $docente);
paso('Asignación del curso', $asig->exists, "{$curso->nombre} → {$docente->nombreCompleto()}");

// 3. Evaluaciones (100 %) y notas
$ev = app(EvaluacionService::class);
$e1 = $ev->crear($asig, ['nombre' => 'Prácticas', 'peso' => 40]);
$e2 = $ev->crear($asig, ['nombre' => 'Examen final', 'peso' => 60]);
app(CalificacionService::class)->guardarLote($asig, [$m->id => [$e1->id => 12, $e2->id => 11]]); // 11.4 → 11
paso('Evaluaciones y calificaciones', (int) $asig->evaluaciones()->sum('peso') === 100);

// 4. Cerrar notas (sincroniza el padrón del curso por la API antes) y aprobar → envío
$actas = app(ActaService::class);
$regular = $actas->cerrarNotas($asig, $docente->user);
$jefe = User::where('role', Rol::JEFE_ACADEMICO->value)->firstOrFail();
$actas->aprobar($regular, $jefe);
$envio = app(EnvioActaService::class);
$envio->enviar($regular->refresh());
paso('Acta regular cerrada, aprobada y enviada', $regular->refresh()->estado === EstadoActa::ENVIADA, "{$regular->codigo} · nota ".$regular->notas[0]['nota']);

// 5. Reenvío idempotente (directo a la API, como haría un reintento tras un corte)
$repetida = app(MatriculaApiClient::class)->enviarActa($envio->datos($regular));
paso('Reenviar la misma acta no duplica', ($repetida['data']['repetida'] ?? false) === true);

// 6. Rectificatoria: 11 → 14 (la nota vigente es la del acta regular)
$rect = $actas->rectificar($asig->refresh(), $jefe, [$m->id => 14], 'Error de transcripción en el examen final');
$envio->enviar($rect->refresh());
paso('Rectificatoria enviada', $rect->refresh()->estado === EstadoActa::ENVIADA, $rect->codigo);

// 7. Una regular tardía (otro código) después de la rectificatoria: Matrícula debe responder 409
try {
    app(MatriculaApiClient::class)->enviarActa(['codigo' => 'ACTA-E2E-REGULAR-TARDIA'] + $envio->datos($regular));
    paso('Regular tardía rechazada (409)', false, 'Matrícula la aceptó');
} catch (MatriculaApiException $e) {
    paso('Regular tardía rechazada (409)', $e->estado === 409, $e->getMessage());
}

echo PHP_EOL."DATOS PARA MATRÍCULA: dni={$m->estudiante->dni} curso_ref={$curso->ref_id} periodo_ref={$activo->ref_id} regular={$regular->codigo} rect={$rect->codigo}".PHP_EOL;
echo "RESULTADO ACADÉMICO: {$ok} OK, {$fallas} FALLA(S)".PHP_EOL;
exit($fallas ? 1 : 0);

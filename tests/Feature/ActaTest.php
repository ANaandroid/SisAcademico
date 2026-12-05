<?php

namespace Tests\Feature;

use App\Enums\EstadoActa;
use App\Enums\EstadoAsignacion;
use App\Enums\OrigenDato;
use App\Enums\Rol;
use App\Mail\Aviso;
use App\Models\Acta;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** RF-A14 y RA-06: cierre de notas → acta → aprobación del jefe → envío idempotente a Matrícula. */
class ActaTest extends TestCase
{
    use RefreshDatabase;

    private Docente $docente;

    private User $jefe;

    private Asignacion $asignacion;

    /** @var list<Matriculado> */
    private array $m = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->simularPadron(); // 7.6: al cerrar se pide la lista del curso a Matrícula
        config(['academico.matricula.url' => 'https://matricula.test/api/v1', 'academico.matricula.token' => 'sismat_prueba']);
        $this->docente = $this->docente(['apellidos' => 'Mamani']);
        $this->jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $r = fn (int $ref) => ['origen' => OrigenDato::MATRICULA, 'ref_id' => $ref];
        $programa = Programa::create(['nombre' => 'APSTI'] + $r(1));
        $periodo = Periodo::create(['nombre' => '2026-2', 'fecha_inicio' => today()->subDays(90), 'fecha_fin' => today()->addDays(10), 'estado' => 'activo'] + $r(3));
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos II', 'ciclo' => 3, 'horas' => 4, 'creditos' => 4] + $r(13));
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
        $e1 = $this->asignacion->evaluaciones()->create(['nombre' => 'Práctica', 'peso' => 50]);
        $e2 = $this->asignacion->evaluaciones()->create(['nombre' => 'Examen', 'peso' => 50, 'orden' => 2]);
        foreach ([['70000001', 'Ana', 'Apaza', 15, 16], ['70000002', 'Luis', 'Ccori', 10, 11], ['70000003', 'Rosa', 'Huamán', 12, 13]] as $i => [$dni, $nombres, $apellidos, $n1, $n2]) {
            $est = Estudiante::create(compact('dni', 'nombres', 'apellidos') + ['programa_id' => $programa->id, 'ciclo_actual' => 3] + $r(100 + $i));
            $this->m[$i] = Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $est->id, 'ciclo_matricula' => 3, 'origen' => OrigenDato::MATRICULA]);
            $this->m[$i]->calificaciones()->createMany([['evaluacion_id' => $e1->id, 'nota' => $n1], ['evaluacion_id' => $e2->id, 'nota' => $n2]]);
        }
    }

    private function cerrar()
    {
        return $this->actingAs($this->docente->user)->post("/mis-cursos/{$this->asignacion->id}/cerrar");
    }

    private function respuestaOk(bool $repetida = false): array
    {
        return ['message' => 'Acta registrada.', 'data' => ['codigo' => 'X', 'repetida' => $repetida, 'notas' => []]];
    }

    public function test_el_docente_cierra_y_queda_el_acta_por_aprobar(): void
    {
        $this->actingAs($this->docente->user)->get("/mis-cursos/{$this->asignacion->id}/actas")->assertOk()->assertSee('Cerrar notas y generar el acta');
        $this->cerrar()->assertSessionHas('success', fn ($m) => str_contains($m, 'ACTA-2026-2-13-A-R1'));

        $acta = Acta::firstOrFail();
        $this->assertSame(EstadoActa::BORRADOR, $acta->estado);
        $this->assertSame(EstadoAsignacion::CERRADA, $this->asignacion->refresh()->estado);
        $this->assertSame([['70000001', 16, 'aprobado', false], ['70000002', 11, 'desaprobado', true], ['70000003', 13, 'aprobado', false]],
            collect($acta->notas)->map(fn ($f) => [$f['dni'], $f['nota'], $f['condicion'], $f['recupera']])->all()); // 15,5 → 16 y 12,5 → 13
        $this->assertTrue(Auditoria::where('accion', 'cerrar_notas')->exists());

        // Cerrado: el docente ya no cambia notas ni vuelve a cerrar.
        $this->put("/mis-cursos/{$this->asignacion->id}/notas", ['notas' => [$this->m[0]->id => []]])->assertForbidden();
        $this->post("/mis-cursos/{$this->asignacion->id}/cerrar")->assertForbidden();
        $this->get("/actas/{$acta->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->docente()->user)->get("/actas/{$acta->id}/pdf")->assertForbidden();
    }

    public function test_al_cerrar_se_actualiza_la_lista_del_curso_desde_matricula(): void
    {
        // En Matrícula: Rosa anuló su matrícula y entró Pedro a última hora.
        $this->padron = function (array $filas) {
            $filas = array_values(array_filter($filas, fn ($f) => $f['estudiante']['dni'] !== '70000003'));
            $filas[] = ['curso_id' => 13, 'tipo' => 'regular', 'ciclo_matricula' => 3, 'estudiante' => [
                'id' => 200, 'dni' => '70000009', 'nombres' => 'Pedro', 'apellidos' => 'Quispe', 'programa_id' => 1, 'ciclo_actual' => 3, 'estado' => 'activo']];

            return $filas;
        };

        $this->cerrar()->assertSessionHas('error', fn ($m) => str_contains($m, 'Faltan notas de 1') && str_contains($m, 'Pedro'));
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r['curso_id'] === 13);
        $this->assertFalse($this->m[2]->refresh()->vigente);
        $this->assertSame(0, Acta::count());
        $this->assertTrue(Auditoria::where('accion', 'sincronizar_curso')->exists());

        // Pedro rinde todo y ya se puede cerrar; el acta sale sin Rosa.
        $pedro = Matriculado::whereHas('estudiante', fn ($q) => $q->where('dni', '70000009'))->firstOrFail();
        foreach ($this->asignacion->evaluaciones as $ev) {
            $pedro->calificaciones()->create(['evaluacion_id' => $ev->id, 'nota' => 14]);
        }
        $this->cerrar()->assertSessionHas('success');
        $this->assertEqualsCanonicalizing(['70000001', '70000002', '70000009'], array_column(Acta::firstOrFail()->notas, 'dni'));
    }

    public function test_si_matricula_no_responde_no_se_cierra_con_una_lista_vieja(): void
    {
        Sleep::fake();
        $this->padron = fn () => Http::response(['message' => 'error'], 500);

        $this->cerrar()->assertSessionHas('error', fn ($m) => str_contains($m, 'No se pudo actualizar la lista de estudiantes') && str_contains($m, 'siguen abiertas'));
        $this->assertTrue($this->asignacion->refresh()->estaAbierta());
        $this->assertSame(0, Acta::count());
    }

    public function test_no_cierra_con_notas_faltantes(): void
    {
        $this->m[2]->calificaciones()->first()->delete();
        $this->cerrar()->assertSessionHas('error', fn ($m) => str_contains($m, 'Faltan notas de 1 estudiante(s): Huamán, Rosa'));
        $this->assertSame(0, Acta::count());
        $this->assertTrue($this->asignacion->refresh()->estaAbierta());
    }

    public function test_el_jefe_aprueba_y_se_envia_a_matricula(): void
    {
        Http::fake(['matricula.test/api/v1/actas' => Http::response($this->respuestaOk(), 201)]);
        $this->cerrar();
        $acta = Acta::firstOrFail();

        $this->actingAs($this->jefe)->get('/actas?estado=borrador')->assertOk()->assertSee('ACTA-2026-2-13-A-R1')->assertSee('Mamani');
        $this->get('/dashboard')->assertSee('Actas por aprobar');
        $this->patch("/actas/{$acta->id}/aprobar")->assertSessionHas('success', fn ($m) => str_contains($m, 'aprobada y enviada'));

        $acta->refresh();
        $this->assertSame(EstadoActa::ENVIADA, $acta->estado);
        $this->assertNotNull($acta->enviada_en);
        $this->assertSame(EstadoAsignacion::ENVIADA, $this->asignacion->refresh()->estado);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r->hasHeader('Authorization', 'Bearer sismat_prueba')
            && $r['codigo'] === 'ACTA-2026-2-13-A-R1' && $r['periodo_id'] === 3 && $r['curso_id'] === 13 && $r['tipo'] === 'regular'
            && $r['notas'] === [['dni' => '70000001', 'nota' => 16], ['dni' => '70000002', 'nota' => 11], ['dni' => '70000003', 'nota' => 13]]);

        // Idempotente: reenviar un acta ya enviada no llama otra vez a la API.
        $this->post("/actas/{$acta->id}/enviar")->assertSessionHas('success');
        $this->assertCount(1, Http::recorded(fn (Request $r) => $r->method() === 'POST'));
    }

    public function test_si_matricula_no_responde_queda_pendiente_y_se_reintenta(): void
    {
        Http::fakeSequence('matricula.test/api/v1/actas')->push(['message' => 'error'], 500)->push(['message' => 'error'], 500)->push(['message' => 'error'], 500)->push(['message' => 'error'], 500)
            ->push($this->respuestaOk(true), 200);
        $this->cerrar();
        $acta = Acta::firstOrFail();

        $this->actingAs($this->jefe)->patch("/actas/{$acta->id}/aprobar")->assertSessionHas('error', fn ($m) => str_contains($m, 'aprobada, pero no se envió') && str_contains($m, 'error interno (500)'));
        $acta->refresh();
        $this->assertSame(EstadoActa::APROBADA, $acta->estado);
        $this->assertSame(1, $acta->intentos);
        $this->assertTrue($acta->pendienteDeEnvio());
        $this->get('/actas')->assertSee('Reintentar envío');

        // El comando programado espera su turno (15 min tras el primer fallo) y luego lo reintenta;
        // Matrícula responde «repetida» y no duplica.
        $this->artisan('academico:reenviar-actas')->expectsOutputToContain('esperando su turno: 1')->assertSuccessful();
        $this->travel(16)->minutes();
        $this->artisan('academico:reenviar-actas')->expectsOutputToContain('Actas enviadas: 1')->assertSuccessful();
        $this->assertSame(EstadoActa::ENVIADA, $acta->refresh()->estado);
        $this->assertTrue(Auditoria::where('accion', 'enviar_acta')->where('detalle', 'like', '%no se duplicó%')->exists());
    }

    public function test_los_reintentos_esperan_cada_vez_mas_y_se_detienen_con_aviso(): void
    {
        Sleep::fake();
        config(['academico.matricula.max_intentos' => 3]);
        Http::fake(['matricula.test/*' => Http::response(['message' => 'error'], 500)]);
        $this->usuario(Rol::ADMIN);
        $this->cerrar();
        $acta = Acta::firstOrFail();
        $this->actingAs($this->jefe)->patch("/actas/{$acta->id}/aprobar"); // intento 1

        $this->assertEquals(now()->addMinutes(15)->startOfMinute(), $acta->refresh()->proximo_intento_en->startOfMinute());
        $this->travel(16)->minutes();
        $this->artisan('academico:reenviar-actas')->assertFailed(); // intento 2 → espera 30 min
        $this->assertSame(2, $acta->refresh()->intentos);
        $this->assertEquals(now()->addMinutes(30)->startOfMinute(), $acta->proximo_intento_en->startOfMinute());

        $this->travel(20)->minutes();
        $this->artisan('academico:reenviar-actas')->expectsOutputToContain('esperando su turno: 1')->assertSuccessful();
        $this->assertSame(2, $acta->refresh()->intentos);

        $this->travel(11)->minutes();
        $this->artisan('academico:reenviar-actas')->assertFailed(); // intento 3 = máximo → se detiene
        $this->assertTrue($acta->refresh()->envioDetenido());
        $this->assertNull($acta->proximo_intento_en);
        Mail::assertSent(Aviso::class, fn (Aviso $m) => $m->hasTo($this->jefe->email) && str_contains($m->asunto, $acta->codigo));
        Mail::assertSent(Aviso::class, fn (Aviso $m) => str_contains($m->asunto, 'Acta sin enviar') && $m->hasTo(User::where('role', 'admin')->value('email')));
        $this->assertTrue(Auditoria::where('accion', 'acta_detenida')->exists());

        // Detenida: el cron ya no la toca, ni siquiera días después.
        $llamadas = count(Http::recorded());
        $this->travel(3)->days();
        $this->artisan('academico:reenviar-actas')->expectsOutputToContain('detenidas: 1')->assertSuccessful();
        $this->assertCount($llamadas, Http::recorded());
        $this->get('/actas')->assertSee('Envío automático detenido');
    }

    public function test_un_409_detiene_el_envio_automatico_al_instante_y_el_boton_lo_reanuda(): void
    {
        Http::fakeSequence('matricula.test/api/v1/actas')
            ->push(['message' => 'El acta no se registró.', 'errores' => [['dni' => '70000001', 'motivo' => 'Ya tiene la nota del acta X (rectificatoria).']]], 409)
            ->push($this->respuestaOk(), 201);
        $this->cerrar();
        $acta = Acta::firstOrFail();
        $this->actingAs($this->jefe)->patch("/actas/{$acta->id}/aprobar");

        $this->assertTrue($acta->refresh()->envioDetenido());
        $this->assertSame(1, $acta->intentos);
        Mail::assertSent(Aviso::class, fn (Aviso $m) => str_contains($m->asunto, 'Acta sin enviar'));

        // Arreglado el problema, el jefe lo reintenta a mano.
        $this->post("/actas/{$acta->id}/enviar")->assertSessionHas('success');
        $this->assertSame(EstadoActa::ENVIADA, $acta->refresh()->estado);
        $this->assertNull($acta->detenida_en);
    }

    public function test_dos_reenvios_a_la_vez_no_se_pisan(): void
    {
        $candado = Cache::lock('reenviar-actas', 60);
        $candado->get();
        $this->artisan('academico:reenviar-actas')->expectsOutputToContain('Otro reenvío sigue en curso')->assertSuccessful();
        $candado->release();
    }

    public function test_rechazo_422_muestra_el_detalle(): void
    {
        Http::fake(['matricula.test/*' => Http::response(['message' => 'El acta no se registró.', 'errores' => [['dni' => '70000002', 'motivo' => 'no tiene matrícula en el curso']]], 422)]);
        $this->cerrar();
        $acta = Acta::firstOrFail();
        $this->actingAs($this->jefe)->patch("/actas/{$acta->id}/aprobar");

        $this->assertStringContainsString('DNI 70000002: no tiene matrícula en el curso', $acta->refresh()->ultimo_error);
        $this->assertSame(EstadoActa::APROBADA, $acta->estado);
    }

    public function test_observada_vuelve_al_docente_y_genera_otro_codigo(): void
    {
        $this->cerrar();
        $acta = Acta::firstOrFail();
        $this->actingAs($this->jefe)->patch("/actas/{$acta->id}/observar", ['motivo' => 'Revise la nota de Ccori'])->assertSessionHas('success');

        $this->assertSame(EstadoActa::OBSERVADA, $acta->refresh()->estado);
        $this->assertTrue($this->asignacion->refresh()->estaAbierta());
        Mail::assertSent(Aviso::class, fn (Aviso $m) => $m->hasTo($this->docente->user->email) && in_array('Observación: Revise la nota de Ccori', $m->lineas, true));
        $this->patch("/actas/{$acta->id}/aprobar")->assertSessionHas('error');

        $this->cerrar()->assertSessionHas('success', fn ($m) => str_contains($m, 'ACTA-2026-2-13-A-R2'));
        $this->assertSame(2, Acta::count());
    }

    public function test_curso_local_se_aprueba_sin_enviar(): void
    {
        Http::fake();
        foreach ([$this->asignacion->periodo, $this->asignacion->curso] as $modelo) {
            $modelo->update(['origen' => OrigenDato::LOCAL, 'ref_id' => null]);
        }
        $this->cerrar()->assertSessionHas('success', fn ($m) => str_contains($m, 'ACTA-2026-2-L'));
        $acta = Acta::firstOrFail();

        $this->actingAs($this->jefe)->patch("/actas/{$acta->id}/aprobar")->assertSessionHas('success', fn ($m) => str_contains($m, 'no se envía'));
        $this->assertSame(EstadoActa::APROBADA, $acta->refresh()->estado);
        Http::assertNothingSent();
    }

    public function test_solo_la_gestion_revisa_actas(): void
    {
        $this->cerrar();
        $acta = Acta::firstOrFail();
        $this->actingAs($this->docente->user);
        $this->get('/actas')->assertForbidden();
        $this->patch("/actas/{$acta->id}/aprobar")->assertForbidden();
    }
}

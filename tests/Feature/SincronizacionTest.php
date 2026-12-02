<?php

namespace Tests\Feature;

use App\Enums\EstadoPeriodo;
use App\Enums\OrigenDato;
use App\Enums\Rol;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\Sincronizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** RF-A03: importación desde el Sistema de Matrículas. */
class SincronizacionTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array<string, mixed>> */
    private array $matriculados;

    private string $nombreCurso = 'Base de datos II';

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        config(['academico.matricula.url' => 'https://matricula.test/api/v1', 'academico.matricula.token' => 'sismat_prueba']);
        $this->matriculados = [
            $this->fila(13, 101, '70000001', 'Ana Lucía', 'Quispe Mamani'),
            $this->fila(13, 102, '70000002', 'Luis', 'Huamán Ccori'),
            $this->fila(14, 101, '70000001', 'Ana Lucía', 'Quispe Mamani', 'repitencia'),
        ];
    }

    private function fila(int $curso, int $id, string $dni, string $nombres, string $apellidos, string $tipo = 'regular'): array
    {
        return ['curso_id' => $curso, 'tipo' => $tipo, 'ciclo_matricula' => 3, 'estudiante' => [
            'id' => $id, 'dni' => $dni, 'nombres' => $nombres, 'apellidos' => $apellidos, 'programa_id' => 1, 'ciclo_actual' => 3, 'estado' => 'activo',
        ]];
    }

    private function fingirMatricula(): void
    {
        Http::fake([
            'matricula.test/api/v1/programas' => Http::response(['data' => [['id' => 1, 'nombre' => 'APSTI', 'duracion_ciclos' => 6, 'activo' => true]]]),
            'matricula.test/api/v1/periodos' => Http::response(['data' => [
                ['id' => 3, 'nombre' => '2026-2', 'fecha_inicio' => '2026-08-17', 'fecha_fin' => '2026-12-18', 'estado' => 'activo'],
                ['id' => 2, 'nombre' => '2026-1', 'fecha_inicio' => '2026-03-16', 'fecha_fin' => '2026-07-24', 'estado' => 'cerrado'],
            ]]),
            // Closures: leen el estado actual de la prueba en cada petición (Http::fake acumula, no reemplaza).
            'matricula.test/api/v1/cursos' => fn () => Http::response(['data' => [
                ['id' => 13, 'programa_id' => 1, 'nombre' => $this->nombreCurso, 'ciclo' => 3, 'creditos' => 4, 'horas' => 5, 'activo' => true],
                ['id' => 14, 'programa_id' => 1, 'nombre' => 'Redes I', 'ciclo' => 2, 'creditos' => 3, 'horas' => 4, 'activo' => true],
            ]]),
            'matricula.test/api/v1/periodos/3/matriculados*' => fn () => Http::response(['data' => $this->matriculados, 'meta' => ['pagina' => 1, 'ultima_pagina' => 1, 'total' => count($this->matriculados)]]),
        ]);
    }

    public function test_importa_catalogos_y_matriculados_del_periodo_activo(): void
    {
        $this->fingirMatricula();
        $this->artisan('academico:sincronizar')->expectsOutputToContain('Sincronización terminada')->assertSuccessful();

        $this->assertSame(1, Programa::count());
        $this->assertSame(2, Periodo::count());
        $this->assertSame(EstadoPeriodo::ACTIVO, Periodo::where('nombre', '2026-2')->value('estado'));
        $this->assertSame(2, Curso::count());
        $this->assertSame(2, Estudiante::count());
        $this->assertSame(3, Matriculado::vigentes()->count());

        $ana = Estudiante::where('dni', '70000001')->firstOrFail();
        $this->assertSame(OrigenDato::MATRICULA, $ana->origen);
        $this->assertSame(101, $ana->ref_id);
        $this->assertNotNull($ana->sincronizado_en);
        $this->assertDatabaseHas('auditoria', ['accion' => 'sincronizar']);
        $this->assertSame('ok', Sincronizacion::firstOrFail()->estado);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'periodos/2/matriculados')); // solo el activo
    }

    public function test_repetirla_no_duplica_y_detecta_cambios_y_bajas(): void
    {
        $this->fingirMatricula();
        $this->artisan('academico:sincronizar')->assertSuccessful();

        // Luis anuló su matrícula y el curso cambió de nombre en Matrícula.
        $this->matriculados = array_values(array_filter($this->matriculados, fn ($f) => $f['estudiante']['dni'] !== '70000002'));
        $this->nombreCurso = 'Base de Datos II (actualizado)';
        $this->artisan('academico:sincronizar')->assertSuccessful();

        $this->assertSame(2, Curso::count());
        $this->assertSame('Base de Datos II (actualizado)', Curso::where('ref_id', 13)->value('nombre'));
        $this->assertSame(3, Matriculado::count());
        $this->assertFalse(Matriculado::whereHas('estudiante', fn ($q) => $q->where('dni', '70000002'))->value('vigente'));

        $resumen = Sincronizacion::latest('id')->firstOrFail()->resumen;
        $this->assertSame(1, $resumen['cursos']['actualizados']);
        $this->assertSame(1, $resumen['matriculados']['no vigentes']);
        $this->assertSame(2, $resumen['matriculados']['sin cambios']);
        $this->assertSame(1, $resumen['estudiantes']['sin cambios']); // Ana lleva 2 cursos: cuenta una vez
    }

    public function test_adopta_lo_registrado_localmente_sin_duplicar(): void
    {
        $this->fingirMatricula();
        $programa = Programa::create(['nombre' => 'APSTI']);
        Estudiante::create(['dni' => '70000001', 'nombres' => 'Ana', 'apellidos' => 'Quispe', 'programa_id' => $programa->id]);
        Periodo::create(['nombre' => '2026-2', 'fecha_inicio' => '2026-08-01', 'fecha_fin' => '2026-12-01']);

        $this->artisan('academico:sincronizar')->assertSuccessful();

        $this->assertSame(1, Programa::count());
        $this->assertSame(2, Estudiante::count());
        $ana = Estudiante::where('dni', '70000001')->firstOrFail();
        $this->assertSame(OrigenDato::MATRICULA, $ana->origen);
        $this->assertSame('Ana Lucía', $ana->nombres);
        $this->assertSame(1, Sincronizacion::firstOrFail()->resumen['estudiantes']['vinculados']);
    }

    public function test_si_matricula_falla_no_cambia_nada_y_queda_en_el_historial(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Unauthenticated.'], 401)]);
        $this->artisan('academico:sincronizar')->expectsOutputToContain('rechazó el token')->assertFailed();

        $this->assertSame(0, Programa::count());
        $registro = Sincronizacion::firstOrFail();
        $this->assertSame('error', $registro->estado);
        $this->assertStringContainsString('rechazó el token', $registro->error);
    }

    public function test_sincronizar_un_periodo_concreto(): void
    {
        Http::fake(['matricula.test/api/v1/periodos/2/matriculados*' => Http::response(['data' => [], 'meta' => ['ultima_pagina' => 1]])]);
        $this->fingirMatricula();
        $this->artisan('academico:sincronizar', ['--periodo' => '2026-1'])->assertSuccessful();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'periodos/2/matriculados'));

        $this->artisan('academico:sincronizar', ['--periodo' => '1999-1'])->expectsOutputToContain('no existe')->assertFailed();
    }

    public function test_boton_de_sincronizar_y_permisos(): void
    {
        $this->fingirMatricula();
        $jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $this->actingAs($jefe)->get('/integracion')->assertOk()->assertSee('Configurada')->assertSee('Todavía no se ha sincronizado');
        $this->post('/integracion/sincronizar')->assertSessionHas('success');
        $this->get('/integracion')->assertSee('Correcta')->assertSee($jefe->name);
        $this->assertSame($jefe->id, Sincronizacion::firstOrFail()->user_id);

        $this->actingAs($this->docente()->user)->post('/integracion/sincronizar')->assertForbidden();
    }

    public function test_sin_configurar_lo_explica(): void
    {
        config(['academico.matricula.token' => null]);
        $this->actingAs($this->usuario(Rol::ADMIN))->get('/integracion')->assertOk()->assertSee('Sin configurar')->assertDontSee('Sincronizar ahora');
    }

    public function test_esta_programada_a_diario(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('academico:sincronizar')->assertSuccessful();
    }
}

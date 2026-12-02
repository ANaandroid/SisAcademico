<?php

namespace Tests\Feature;

use App\Enums\EstadoAsignacion;
use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A05: asignación de cursos (RA-07 carga horaria, RA-08 período y docente activos). */
class AsignacionTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;

    private Periodo $periodo;

    private Curso $curso;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $programa = Programa::create(['nombre' => 'APSTI']);
        $this->periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo']);
        $this->curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos', 'ciclo' => 3, 'horas' => 6]);
        $estudiante = Estudiante::create(['dni' => '70000001', 'nombres' => 'Ana', 'apellidos' => 'Quispe', 'programa_id' => $programa->id, 'ciclo_actual' => 3]);
        Matriculado::create(['periodo_id' => $this->periodo->id, 'curso_id' => $this->curso->id, 'estudiante_id' => $estudiante->id, 'ciclo_matricula' => 3]);
    }

    public function test_el_jefe_asigna_un_curso_por_pasos_y_queda_en_la_lista(): void
    {
        $docente = $this->docente(['apellidos' => 'Mamani']);
        $this->actingAs($this->jefe);

        $this->get('/asignaciones')->assertOk()->assertSee('1 curso(s) con estudiantes');
        $this->get('/asignaciones/create?programa_id='.$this->curso->programa_id.'&ciclo=3')
            ->assertOk()->assertSee('Base de datos')->assertSee('Sin docente')->assertSee('0/24 h');

        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $docente->id, 'seccion' => 'a'])
            ->assertRedirect(route('asignaciones.create', ['programa_id' => $this->curso->programa_id, 'ciclo' => 3]))->assertSessionHas('success');

        $asignacion = Asignacion::firstOrFail();
        $this->assertSame('A', $asignacion->seccion);
        $this->assertSame(EstadoAsignacion::ABIERTA, $asignacion->estado);
        $this->assertTrue(Auditoria::where('accion', 'asignar_curso')->exists());

        $this->get('/asignaciones')->assertOk()->assertSee('Mamani')->assertSee('Abierta')->assertDontSee('con estudiantes matriculados');
        $this->get('/asignaciones/create?programa_id='.$this->curso->programa_id.'&ciclo=3')->assertSee('6/24 h')->assertSee('ya tiene sección A');
    }

    public function test_no_se_repite_la_seccion_pero_si_se_abre_otra(): void
    {
        $this->actingAs($this->jefe);
        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $this->docente()->id, 'seccion' => 'A']);

        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $this->docente()->id, 'seccion' => 'A'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ya la dicta'));
        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $this->docente()->id, 'seccion' => 'B'])->assertSessionHas('success');
        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $this->docente()->id, 'seccion' => 'Z'])->assertSessionHasErrors('seccion');

        $this->assertSame(['A', 'B'], Asignacion::orderBy('seccion')->pluck('seccion')->all());
    }

    public function test_ra08_solo_periodo_activo_y_docente_activo(): void
    {
        $this->actingAs($this->jefe);
        $inactivo = $this->docente();
        $inactivo->user->update(['estado' => false]);

        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $inactivo->id, 'seccion' => 'A'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'está inactivo'));
        $this->get('/asignaciones/create?programa_id='.$this->curso->programa_id.'&ciclo=3')->assertDontSee($inactivo->nombreCompleto().' · 0/24 h');

        $this->periodo->update(['estado' => 'cerrado']);
        $this->get('/asignaciones/create')->assertOk()->assertSee('No hay un período activo');
        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $this->docente()->id, 'seccion' => 'A'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'No hay un período activo'));
        $this->assertSame(0, Asignacion::count());
    }

    public function test_ra07_carga_horaria_maxima(): void
    {
        config(['academico.reglas.carga_horaria_maxima' => 10]);
        $docente = $this->docente();
        $otro = Curso::create(['programa_id' => $this->curso->programa_id, 'nombre' => 'Redes', 'ciclo' => 3, 'horas' => 5]);
        $this->actingAs($this->jefe);

        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => $docente->id, 'seccion' => 'A'])->assertSessionHas('success');
        $this->post('/asignaciones', ['curso_id' => $otro->id, 'docente_id' => $docente->id, 'seccion' => 'A'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'tendría 11 h semanales; el máximo es 10 h'));
        $this->assertSame(1, Asignacion::count());
    }

    public function test_cambiar_docente_y_eliminar_solo_mientras_este_abierta(): void
    {
        $this->actingAs($this->jefe);
        $a = Asignacion::create(['periodo_id' => $this->periodo->id, 'curso_id' => $this->curso->id, 'docente_id' => $this->docente()->id]);
        $nuevo = $this->docente(['apellidos' => 'Condori']);

        $this->get("/asignaciones/{$a->id}/edit")->assertOk()->assertSee('Base de datos');
        $this->put("/asignaciones/{$a->id}", ['docente_id' => $nuevo->id, 'seccion' => 'A'])->assertRedirect('/asignaciones?periodo_id='.$this->periodo->id);
        $this->assertTrue($a->refresh()->docente->is($nuevo));
        $this->assertTrue(Auditoria::where('accion', 'actualizar_asignacion')->where('detalle', 'like', 'docente_id:%')->exists());

        $a->update(['estado' => EstadoAsignacion::CERRADA]);
        $this->put("/asignaciones/{$a->id}", ['docente_id' => $this->docente()->id, 'seccion' => 'A'])->assertSessionHas('error', fn ($m) => str_contains($m, 'Notas cerradas'));
        $this->delete("/asignaciones/{$a->id}")->assertSessionHas('error');
        $this->get('/asignaciones')->assertSee('Cerrada');

        $a->update(['estado' => EstadoAsignacion::ABIERTA]);
        $this->delete("/asignaciones/{$a->id}")->assertSessionHas('success');
        $this->assertSame(0, Asignacion::count());
        $this->assertTrue(Auditoria::where('accion', 'eliminar_asignacion')->exists());
    }

    public function test_el_docente_no_entra_a_la_asignacion(): void
    {
        $this->actingAs($this->docente()->user)->get('/asignaciones')->assertForbidden();
        $this->post('/asignaciones', ['curso_id' => $this->curso->id, 'docente_id' => 1, 'seccion' => 'A'])->assertForbidden();
    }
}

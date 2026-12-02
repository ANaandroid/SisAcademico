<?php

namespace Tests\Feature;

use App\Enums\EstadoAsignacion;
use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A09 y RA-05: el docente ve solo sus cursos; la Unidad Académica los ve sin editarlos. */
class MisCursosTest extends TestCase
{
    use RefreshDatabase;

    private Docente $docente;

    private Asignacion $asignacion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->docente = $this->docente(['apellidos' => 'Mamani']);
        $programa = Programa::create(['nombre' => 'APSTI']);
        $periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo']);
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos', 'ciclo' => 3, 'horas' => 4]);
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
        $this->asignacion->horarios()->create(['dia' => 2, 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'aula' => 'LAB 1']);
        foreach ([['70000002', 'Zoila', 'Ccori'], ['70000001', 'Ana', 'Apaza']] as [$dni, $nombres, $apellidos]) {
            $e = Estudiante::create(compact('dni', 'nombres', 'apellidos') + ['programa_id' => $programa->id, 'ciclo_actual' => 3]);
            Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $e->id, 'ciclo_matricula' => 3]);
        }
        Matriculado::latest('id')->first()->update(['vigente' => false]); // Apaza: matrícula anulada en Matrícula
    }

    public function test_el_docente_ve_sus_cursos_y_su_lista(): void
    {
        $this->actingAs($this->docente->user);

        $this->get('/dashboard')->assertOk()->assertSee('Mis cursos en 2027-1')->assertSee('Base de datos')->assertSee('Martes 08:00–10:00 (LAB 1)');
        $this->get('/mis-cursos')->assertOk()->assertSee('Base de datos')->assertSee('1 estudiante(s)')->assertSee('Sílabo: sin subir');
        $this->get("/mis-cursos/{$this->asignacion->id}")->assertOk()
            ->assertSee('Ccori, Zoila')->assertDontSee('Apaza, Ana')->assertDontSee('Solo lectura');
    }

    public function test_ra05_otro_docente_no_entra_y_la_gestion_solo_lee(): void
    {
        $this->actingAs($this->docente()->user);
        $this->get('/mis-cursos')->assertOk()->assertDontSee('Base de datos')->assertSee('No tiene cursos asignados');
        $this->get("/mis-cursos/{$this->asignacion->id}")->assertForbidden();

        $jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $this->actingAs($jefe)->get("/mis-cursos/{$this->asignacion->id}")->assertOk()->assertSee('Solo lectura');
        $this->get('/mis-cursos')->assertForbidden();
        $this->assertFalse($jefe->can('editar', $this->asignacion));
    }

    public function test_cerrada_o_periodo_inactivo_ya_no_se_edita(): void
    {
        $usuario = $this->docente->user;
        $this->assertTrue($usuario->can('editar', $this->asignacion));

        $this->asignacion->update(['estado' => EstadoAsignacion::CERRADA]);
        $this->assertFalse($usuario->can('editar', $this->asignacion->refresh()));

        $this->asignacion->update(['estado' => EstadoAsignacion::ABIERTA]);
        $this->asignacion->periodo->update(['estado' => 'cerrado']);
        $this->assertFalse($usuario->can('editar', $this->asignacion->refresh()));
        $this->actingAs($usuario)->get("/mis-cursos/{$this->asignacion->id}")->assertOk()->assertSee('Solo lectura');
    }
}

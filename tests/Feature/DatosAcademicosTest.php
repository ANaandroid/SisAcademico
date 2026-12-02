<?php

namespace Tests\Feature;

use App\Enums\OrigenDato;
use App\Enums\Rol;
use App\Enums\TipoMatriculado;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A04: datos académicos (importados de Matrícula = solo lectura; locales = editables). */
class DatosAcademicosTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jefe = $this->usuario(Rol::JEFE_ACADEMICO);
    }

    /** @return array{programa: Programa, periodo: Periodo, curso: Curso, estudiante: Estudiante} */
    private function importados(): array
    {
        $m = ['origen' => OrigenDato::MATRICULA, 'sincronizado_en' => now()];
        $programa = Programa::create(['nombre' => 'APSTI', 'ref_id' => 1] + $m);
        $periodo = Periodo::create(['nombre' => '2026-2', 'fecha_inicio' => '2026-08-17', 'fecha_fin' => '2026-12-18', 'estado' => 'activo', 'ref_id' => 3] + $m);
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos II', 'ciclo' => 3, 'horas' => 5, 'ref_id' => 13] + $m);
        $estudiante = Estudiante::create(['dni' => '70000001', 'nombres' => 'Ana', 'apellidos' => 'Quispe', 'programa_id' => $programa->id, 'ciclo_actual' => 3, 'ref_id' => 101] + $m);
        Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $estudiante->id, 'ciclo_matricula' => 3] + $m);

        return compact('programa', 'periodo', 'curso', 'estudiante');
    }

    public function test_las_pantallas_listan_lo_importado_como_solo_lectura(): void
    {
        $d = $this->importados();
        $this->actingAs($this->jefe);

        foreach (['/periodos' => '2026-2', '/programas' => 'APSTI', '/cursos' => 'Base de datos II'] as $url => $texto) {
            $this->get($url)->assertOk()->assertSee($texto)->assertSee('Solo lectura');
        }
        $this->get('/estudiantes')->assertOk()->assertSee('Quispe, Ana')->assertSee('bi-cloud-check', false);
        $this->get('/estudiantes/'.$d['estudiante']->id)->assertOk()->assertSee('Base de datos II')->assertSee('Vigente')->assertSee('Solo lectura');
        $this->get('/matriculados?periodo_id='.$d['periodo']->id.'&curso_id='.$d['curso']->id)->assertOk()->assertSee('Quispe, Ana')->assertSee('Vigentes: 1');

        $this->get('/cursos/'.$d['curso']->id.'/edit')->assertForbidden();
        $this->put('/estudiantes/'.$d['estudiante']->id, ['dni' => '70000001', 'nombres' => 'X', 'apellidos' => 'Y', 'programa_id' => $d['programa']->id, 'ciclo_actual' => 1, 'estado' => 'activo'])->assertForbidden();
        $this->delete('/periodos/'.$d['periodo']->id)->assertForbidden();
        $this->delete('/matriculados/'.Matriculado::firstOrFail()->id)->assertForbidden();
        $this->assertSame('Ana', $d['estudiante']->refresh()->nombres);
    }

    public function test_registro_local_completo_y_matricula_local(): void
    {
        $this->actingAs($this->jefe);

        $this->post('/programas', ['nombre' => 'Contabilidad', 'duracion_ciclos' => 6, 'activo' => 1])->assertRedirect('/programas');
        $programa = Programa::firstOrFail();
        $this->assertSame(OrigenDato::LOCAL, $programa->origen);

        $this->post('/periodos', ['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo'])->assertRedirect('/periodos');
        $this->post('/cursos', ['programa_id' => $programa->id, 'nombre' => 'Contabilidad general', 'ciclo' => 1, 'creditos' => 4, 'horas' => 5, 'activo' => 1])->assertSessionHasNoErrors();
        $this->post('/cursos', ['programa_id' => $programa->id, 'nombre' => 'Contabilidad general', 'ciclo' => 1, 'creditos' => 4, 'horas' => 5])->assertSessionHasErrors('nombre');
        $this->post('/cursos', ['programa_id' => $programa->id, 'nombre' => 'Fuera de plan', 'ciclo' => 9, 'creditos' => 4, 'horas' => 5])->assertSessionHasErrors('ciclo');
        $this->post('/estudiantes', ['dni' => '7100-0001', 'nombres' => 'Rosa', 'apellidos' => 'Ccori', 'programa_id' => $programa->id, 'ciclo_actual' => 1, 'estado' => 'activo'])->assertSessionHasNoErrors();

        $periodo = Periodo::firstOrFail();
        $estudiante = Estudiante::where('dni', '71000001')->firstOrFail();
        $curso = Curso::firstOrFail();

        $this->get('/matriculados/create?periodo_id='.$periodo->id.'&estudiante_id='.$estudiante->id)->assertOk()->assertSee('Contabilidad general');
        $datos = ['periodo_id' => $periodo->id, 'estudiante_id' => $estudiante->id, 'cursos' => [$curso->id]];
        $this->post('/matriculados', $datos)->assertSessionHas('success');
        $this->post('/matriculados', $datos); // repetir no duplica
        $this->assertSame(1, Matriculado::count());
        $fila = Matriculado::firstOrFail();
        $this->assertSame(TipoMatriculado::REGULAR, $fila->tipo);
        $this->assertSame(OrigenDato::LOCAL, $fila->origen);

        $this->delete('/cursos/'.$curso->id)->assertSessionHas('error'); // tiene matriculados
        $this->delete('/matriculados/'.$fila->id)->assertSessionHas('success');
        $this->delete('/cursos/'.$curso->id)->assertSessionHas('success');
        $this->assertDatabaseHas('auditoria', ['accion' => 'matricular_local']);
    }

    public function test_reglas_de_la_matricula_local(): void
    {
        $d = $this->importados();
        $otro = Programa::create(['nombre' => 'Otro']);
        $ajeno = Curso::create(['programa_id' => $otro->id, 'nombre' => 'Ajeno', 'ciclo' => 1, 'horas' => 2]);
        $local = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30']);
        $this->actingAs($this->jefe);

        // En un período del Sistema de Matrículas no se matricula aquí.
        $this->post('/matriculados', ['periodo_id' => $d['periodo']->id, 'estudiante_id' => $d['estudiante']->id, 'cursos' => [$d['curso']->id]])->assertSessionHasErrors('periodo_id');
        // Solo cursos del programa del estudiante.
        $this->post('/matriculados', ['periodo_id' => $local->id, 'estudiante_id' => $d['estudiante']->id, 'cursos' => [$ajeno->id]])->assertSessionHasErrors('cursos');
        $this->post('/matriculados', ['periodo_id' => $local->id, 'estudiante_id' => $d['estudiante']->id, 'cursos' => []])->assertSessionHasErrors('cursos');
        $this->assertSame(1, Matriculado::count());
    }

    public function test_solo_un_periodo_activo(): void
    {
        $this->importados();
        $this->actingAs($this->jefe)->post('/periodos', ['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo'])
            ->assertSessionHasErrors(['estado' => 'Ya está activo el período 2026-2. Desactívelo primero.']);
        $this->post('/periodos', ['nombre' => '27-A', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-01-01', 'estado' => 'inactivo'])
            ->assertSessionHasErrors(['nombre', 'fecha_fin']);
    }

    public function test_el_docente_no_ve_los_datos_academicos(): void
    {
        $docente = $this->docente()->user;
        foreach (['/periodos', '/programas', '/cursos', '/estudiantes', '/matriculados'] as $url) {
            $this->actingAs($docente)->get($url)->assertForbidden();
        }
    }
}

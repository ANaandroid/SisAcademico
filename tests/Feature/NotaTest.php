<?php

namespace Tests\Feature;

use App\Enums\EstadoAsignacion;
use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Calificacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Evaluacion;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A11: grilla de calificaciones con guardado por lotes. */
class NotaTest extends TestCase
{
    use RefreshDatabase;

    private Docente $docente;

    private Asignacion $asignacion;

    private Matriculado $ana;

    private Matriculado $luis;

    private Evaluacion $practica;

    private Evaluacion $examen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->docente = $this->docente();
        $programa = Programa::create(['nombre' => 'APSTI']);
        $periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo']);
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos', 'ciclo' => 3, 'horas' => 4]);
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
        [$this->ana, $this->luis] = collect([['70000001', 'Ana', 'Apaza'], ['70000002', 'Luis', 'Ccori']])->map(function ($d) use ($programa, $periodo, $curso) {
            $e = Estudiante::create(['dni' => $d[0], 'nombres' => $d[1], 'apellidos' => $d[2], 'programa_id' => $programa->id, 'ciclo_actual' => 3, 'origen' => 'local']);

            return Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $e->id, 'ciclo_matricula' => 3]);
        })->all();
        $this->practica = $this->asignacion->evaluaciones()->create(['nombre' => 'Práctica', 'peso' => 40]);
        $this->examen = $this->asignacion->evaluaciones()->create(['nombre' => 'Examen', 'peso' => 60, 'orden' => 2]);
    }

    private function guardar(array $notas)
    {
        return $this->put("/mis-cursos/{$this->asignacion->id}/notas", ['notas' => $notas]);
    }

    public function test_guarda_por_lotes_solo_lo_que_cambia(): void
    {
        $this->actingAs($this->docente->user);
        $this->get("/mis-cursos/{$this->asignacion->id}/notas")->assertOk()->assertSee('Apaza, Ana')->assertSee('Práctica')->assertSee('40 %');

        $p = $this->practica->id;
        $x = $this->examen->id;
        $this->guardar([$this->ana->id => [$p => '15', $x => ''], $this->luis->id => [$p => '08', $x => '12']])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '3 nota(s) registrada(s) o corregida(s), 0 borrada(s)'));
        $this->assertSame(3, Calificacion::count());
        $this->assertSame(8, Calificacion::where('matriculado_id', $this->luis->id)->where('evaluacion_id', $p)->value('nota'));

        // Corrige una, borra otra y deja igual el resto.
        $this->guardar([$this->ana->id => [$p => '16', $x => ''], $this->luis->id => [$p => '08', $x => '']])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 nota(s) registrada(s) o corregida(s), 1 borrada(s)'));
        $this->guardar([$this->ana->id => [$p => '16']])->assertSessionHas('success', 'No había cambios que guardar.');
        $this->assertSame(2, Auditoria::where('accion', 'guardar_notas')->count());

        $this->get("/mis-cursos/{$this->asignacion->id}/notas")->assertSee('value="16"', false)->assertSee('nota-baja', false);
    }

    public function test_valida_la_escala_y_que_la_planilla_sea_del_curso(): void
    {
        $this->actingAs($this->docente->user);
        $p = $this->practica->id;

        $this->guardar([$this->ana->id => [$p => '21']])->assertSessionHasErrors("notas.{$this->ana->id}.{$p}");
        $this->guardar([$this->ana->id => [$p => '12.5']])->assertSessionHasErrors("notas.{$this->ana->id}.{$p}");
        $this->guardar([$this->ana->id => [$p => '-1']])->assertSessionHasErrors("notas.{$this->ana->id}.{$p}");

        // Evaluación de otro curso o estudiante que no está en el curso.
        $otra = Asignacion::create(['periodo_id' => $this->asignacion->periodo_id, 'curso_id' => Curso::create(['programa_id' => $this->asignacion->curso->programa_id, 'nombre' => 'Redes', 'ciclo' => 3])->id, 'docente_id' => $this->docente->id]);
        $ajena = $otra->evaluaciones()->create(['nombre' => 'Ajena', 'peso' => 100]);
        $this->guardar([$this->ana->id => [$ajena->id => '15']])->assertSessionHas('error', fn ($m) => str_contains($m, 'no corresponde a este curso'));
        $this->luis->update(['vigente' => false]);
        $this->guardar([$this->luis->id => [$p => '15']])->assertSessionHas('error');
        $this->assertSame(0, Calificacion::count());
    }

    public function test_ra05_y_estudiante_con_notas_no_se_retira(): void
    {
        $p = $this->practica->id;
        $this->actingAs($this->docente()->user)->guardar([$this->ana->id => [$p => '15']])->assertForbidden();
        $this->actingAs($this->usuario(Rol::JEFE_ACADEMICO))->get("/mis-cursos/{$this->asignacion->id}/notas")->assertOk()->assertDontSee('Guardar notas');
        $this->guardar([$this->ana->id => [$p => '15']])->assertForbidden();

        $this->actingAs($this->docente->user)->guardar([$this->ana->id => [$p => '15']])->assertSessionHas('success');
        $this->asignacion->update(['estado' => EstadoAsignacion::CERRADA]);
        $this->guardar([$this->ana->id => [$p => '18']])->assertForbidden();

        $this->actingAs($this->usuario(Rol::JEFE_ACADEMICO))->delete("/matriculados/{$this->ana->id}")->assertSessionHas('error', fn ($m) => str_contains($m, 'ya tiene notas'));
        $this->assertTrue($this->ana->exists());
    }
}

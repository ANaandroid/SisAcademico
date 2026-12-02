<?php

namespace Tests\Feature;

use App\Enums\EstadoAsignacion;
use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Horario;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A06 y RA-07: horarios sin cruces de docente ni de aula, dentro de las horas del curso y la carga máxima. */
class HorarioTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;

    private Periodo $periodo;

    private Programa $programa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $this->programa = Programa::create(['nombre' => 'APSTI']);
        $this->periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo']);
    }

    private function asignacion(Docente $docente, string $curso, int $horas = 6): Asignacion
    {
        $c = Curso::create(['programa_id' => $this->programa->id, 'nombre' => $curso, 'ciclo' => 1, 'horas' => $horas]);

        return Asignacion::create(['periodo_id' => $this->periodo->id, 'curso_id' => $c->id, 'docente_id' => $docente->id]);
    }

    private function bloque(Asignacion $a, int $dia, string $inicio, string $fin, string $aula = 'A-101')
    {
        return $this->post("/asignaciones/{$a->id}/horario", ['dia' => $dia, 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'aula' => $aula]);
    }

    public function test_agrega_bloques_y_se_ven_en_la_semana(): void
    {
        $a = $this->asignacion($this->docente(['apellidos' => 'Mamani']), 'Base de datos');
        $this->actingAs($this->jefe);

        $this->get("/asignaciones/{$a->id}/horario")->assertOk()->assertSee('Todavía no tiene horario')->assertSee('0 / 6 h');
        $this->bloque($a, 1, '08:00', '10:00', ' lab  2 ')->assertSessionHas('success');
        $this->bloque($a, 1, '10:00', '12:00', 'LAB 2')->assertSessionHas('success'); // contiguo: no cruza

        $this->assertSame(['LAB 2', 'LAB 2'], Horario::pluck('aula')->all());
        $this->get("/asignaciones/{$a->id}/horario")->assertSee('Lunes 08:00–10:00 (LAB 2)')->assertSee('4 / 6 h');
        $this->get('/horarios?aula=lab 2')->assertOk()->assertSee('Base de datos')->assertSee('Mamani');
        $this->get('/horarios?programa_id='.$this->programa->id.'&ciclo=1')->assertOk()->assertSee('10:00–12:00');
        $this->assertSame(2, Auditoria::where('accion', 'agregar_horario')->count());
    }

    public function test_rechaza_cruce_del_docente_y_del_aula(): void
    {
        $docente = $this->docente();
        $a = $this->asignacion($docente, 'Base de datos');
        $b = $this->asignacion($docente, 'Redes');
        $otro = $this->asignacion($this->docente(), 'Inglés');
        $this->actingAs($this->jefe);
        $this->bloque($a, 2, '08:00', '10:00', 'A-101');

        $this->bloque($b, 2, '09:00', '11:00', 'B-202')->assertSessionHas('error', fn ($m) => str_contains($m, 'Cruce de horario del docente: ya dicta Base de datos'));
        $this->bloque($otro, 2, '07:30', '08:30', 'a-101')->assertSessionHas('error', fn ($m) => str_contains($m, 'El aula A-101 está ocupada'));
        $this->bloque($otro, 2, '08:00', '10:00', 'B-202')->assertSessionHas('success'); // otra aula, otro docente
        $this->bloque($b, 3, '08:00', '10:00', 'A-101')->assertSessionHas('success'); // otro día

        $this->assertSame(3, Horario::count());
    }

    public function test_no_supera_horas_del_curso_ni_la_carga_maxima(): void
    {
        $docente = $this->docente();
        $a = $this->asignacion($docente, 'Base de datos', 3);
        $this->actingAs($this->jefe);

        $this->bloque($a, 1, '08:00', '10:00')->assertSessionHas('success');
        $this->bloque($a, 2, '08:00', '10:00')->assertSessionHas('error', fn ($m) => str_contains($m, 'El curso tiene 3 h semanales; con este bloque el horario sumaría 4 h'));

        config(['academico.reglas.carga_horaria_maxima' => 4]);
        $libre = $this->asignacion($docente, 'Tutoría', 0); // sin horas en el plan: solo cuenta la carga del docente
        $this->bloque($libre, 2, '08:00', '10:30')->assertSessionHas('error', fn ($m) => str_contains($m, 'tendría 4,5 h de clase por semana; el máximo es 4 h'));
        $this->bloque($libre, 2, '08:00', '10:00')->assertSessionHas('success');
    }

    public function test_validacion_de_horas_y_bloqueo_si_no_esta_abierta(): void
    {
        $a = $this->asignacion($this->docente(), 'Base de datos');
        $this->actingAs($this->jefe);

        $this->bloque($a, 1, '10:00', '09:00')->assertSessionHasErrors('hora_fin');
        $this->bloque($a, 7, '06:00', '08:00')->assertSessionHasErrors(['dia', 'hora_inicio']);
        $this->bloque($a, 1, '08:00', '09:00', '<script>')->assertSessionHasErrors('aula');

        $this->bloque($a, 1, '08:00', '09:00');
        $a->update(['estado' => EstadoAsignacion::CERRADA]);
        $this->bloque($a, 2, '08:00', '09:00')->assertSessionHas('error');
        $this->delete('/horarios/'.Horario::firstOrFail()->id)->assertSessionHas('error');
        $this->get("/asignaciones/{$a->id}/horario")->assertOk()->assertSee('Solo se modifica en asignaciones abiertas');

        $a->update(['estado' => EstadoAsignacion::ABIERTA]);
        $this->delete('/horarios/'.Horario::firstOrFail()->id)->assertSessionHas('success');
        $this->assertSame(0, Horario::count());
    }

    public function test_cambiar_docente_respeta_su_horario(): void
    {
        $ocupado = $this->docente(['apellidos' => 'Ocupado']);
        $this->asignacion($ocupado, 'Redes')->horarios()->create(['dia' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'aula' => 'B-1']);
        $a = $this->asignacion($this->docente(), 'Base de datos');
        $a->horarios()->create(['dia' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '11:00', 'aula' => 'A-1']);
        $this->actingAs($this->jefe);

        $this->put("/asignaciones/{$a->id}", ['docente_id' => $ocupado->id, 'seccion' => 'A'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'tiene cruce de horario: el Lunes dicta Redes'));
        $this->put("/asignaciones/{$a->id}", ['docente_id' => $this->docente()->id, 'seccion' => 'A'])->assertSessionHas('success');
    }

    public function test_eliminar_la_asignacion_borra_su_horario(): void
    {
        $a = $this->asignacion($this->docente(), 'Base de datos');
        $a->horarios()->create(['dia' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'aula' => 'A-1']);
        $this->actingAs($this->jefe)->delete("/asignaciones/{$a->id}")->assertSessionHas('success');
        $this->assertSame(0, Horario::count());
    }
}

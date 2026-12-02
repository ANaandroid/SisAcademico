<?php

namespace Tests\Feature;

use App\Enums\EstadoAsignacion;
use App\Enums\EstadoSilabo;
use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\Silabo;
use App\Services\Academico\AvanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A08: panel «Avance» (cursos sin docente, horarios, sílabos y notas sin cerrar). */
class AvanceTest extends TestCase
{
    use RefreshDatabase;

    private Periodo $periodo;

    protected function setUp(): void
    {
        parent::setUp();
        $programa = Programa::create(['nombre' => 'APSTI']);
        $this->periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo']);
        $estudiante = Estudiante::create(['dni' => '70000001', 'nombres' => 'Ana', 'apellidos' => 'Quispe', 'programa_id' => $programa->id, 'ciclo_actual' => 1]);
        $docente = $this->docente(['apellidos' => 'Mamani']);

        // 4 cursos con estudiantes: 3 asignados (uno con horario, uno con sílabo aprobado, uno con notas cerradas) y 1 sin docente.
        foreach (['Base de datos', 'Redes', 'Inglés', 'Ofimática'] as $i => $nombre) {
            $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => $nombre, 'ciclo' => 1, 'horas' => 4]);
            Matriculado::create(['periodo_id' => $this->periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $estudiante->id, 'ciclo_matricula' => 1]);
            if ($i < 3) {
                $a = Asignacion::create(['periodo_id' => $this->periodo->id, 'curso_id' => $curso->id, 'docente_id' => $docente->id]);
                match ($i) {
                    0 => $a->horarios()->create(['dia' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'aula' => 'A-1']),
                    1 => Silabo::create(['asignacion_id' => $a->id, 'archivo' => 'x.pdf', 'nombre_original' => 'x.pdf', 'tamano' => 10, 'estado' => EstadoSilabo::APROBADO, 'subido_en' => now()]),
                    2 => $a->update(['estado' => EstadoAsignacion::CERRADA]),
                };
            }
        }
        Silabo::create(['asignacion_id' => Asignacion::first()->id, 'archivo' => 'y.pdf', 'nombre_original' => 'y.pdf', 'tamano' => 10, 'subido_en' => now()]);
    }

    public function test_resumen_del_periodo(): void
    {
        $r = app(AvanceService::class)->resumen($this->periodo);

        $this->assertSame(['Ofimática'], $r['sinDocente']->pluck('nombre')->all());
        $this->assertSame(1, $r['sinDocente']->first()->matriculados_count);
        $this->assertSame([
            'asignaciones' => 3, 'cursos_con_docente' => 3, 'sin_docente' => 1, 'sin_horario' => 2,
            'silabo_sin' => 1, 'silabo_pendiente' => 1, 'silabo_observado' => 0, 'silabo_aprobado' => 1,
            'notas_abiertas' => 2, 'notas_cerradas' => 1, 'enviadas' => 0,
        ], $r['totales']);
        $this->assertSame(['cursos' => 3, 'horas' => 12, 'sin_horario' => 2, 'silabos' => 1, 'cerradas' => 1], array_slice($r['docentes']->first(), 1));
    }

    public function test_el_panel_y_el_inicio_muestran_los_pendientes(): void
    {
        $this->actingAs($this->usuario(Rol::JEFE_ACADEMICO));

        $this->get('/avance')->assertOk()
            ->assertSee('Cursos con estudiantes y sin docente')->assertSee('Ofimática')
            ->assertSee('3 / 4 (75 %)', false)->assertSee('1 sin subir · 0 observados')->assertSee('Mamani');
        $this->get('/dashboard')->assertOk()->assertSee('Cursos sin docente (2027-1)')->assertSee('Sílabos por revisar');

        $this->actingAs($this->docente()->user)->get('/avance')->assertForbidden();
    }
}

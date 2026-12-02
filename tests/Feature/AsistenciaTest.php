<?php

namespace Tests\Feature;

use App\Enums\EstadoAsignacion;
use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Asistencia;
use App\Models\Auditoria;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\Sesion;
use App\Services\Academico\AsistenciaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A12 y RA-03: sesiones, asistencia y DPI por más del 30 % de faltas. */
class AsistenciaTest extends TestCase
{
    use RefreshDatabase;

    private Docente $docente;

    private Asignacion $asignacion;

    private Matriculado $ana;

    private Matriculado $luis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->docente = $this->docente();
        $programa = Programa::create(['nombre' => 'APSTI']);
        $periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => today()->subDays(60), 'fecha_fin' => today()->addDays(60), 'estado' => 'activo']);
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos', 'ciclo' => 3, 'horas' => 4]);
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
        [$this->ana, $this->luis] = collect([['70000001', 'Ana', 'Apaza'], ['70000002', 'Luis', 'Ccori']])->map(function ($d) use ($programa, $periodo, $curso) {
            $e = Estudiante::create(['dni' => $d[0], 'nombres' => $d[1], 'apellidos' => $d[2], 'programa_id' => $programa->id, 'ciclo_actual' => 3]);

            return Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $e->id, 'ciclo_matricula' => 3]);
        })->all();
    }

    private function tomar(int $haceDias, string $ana, string $luis = 'presente')
    {
        return $this->post("/mis-cursos/{$this->asignacion->id}/asistencia", [
            'fecha' => today()->subDays($haceDias)->format('Y-m-d'), 'tema' => 'Tema '.$haceDias,
            'estados' => [$this->ana->id => $ana, $this->luis->id => $luis],
        ]);
    }

    public function test_toma_asistencia_y_calcula_el_dpi(): void
    {
        $this->actingAs($this->docente->user);
        $this->get("/mis-cursos/{$this->asignacion->id}/asistencia/nueva")->assertOk()->assertSee('Apaza, Ana')->assertSee('Todos presentes');

        // Ana: 3 faltas y 1 justificada en 9 sesiones → 33,3 % > 30 % → DPI. Luis: 1 tardanza.
        $ana = ['falta', 'falta', 'falta', 'justificada', 'presente', 'presente', 'presente', 'presente', 'tardanza'];
        foreach ($ana as $i => $estado) {
            $this->tomar(20 - $i, $estado, $i === 0 ? 'tardanza' : 'presente')->assertRedirect("/mis-cursos/{$this->asignacion->id}/asistencia");
        }

        $r = app(AsistenciaService::class)->resumen($this->asignacion);
        $this->assertSame(['sesiones' => 9, 'presente' => 4, 'tardanza' => 1, 'falta' => 3, 'justificada' => 1, 'faltas_computables' => 3, 'porcentaje' => 33.3, 'dpi' => true], $r[$this->ana->id]);
        $this->assertFalse($r[$this->luis->id]['dpi']);
        $this->assertSame(0.0, $r[$this->luis->id]['porcentaje']);

        // Con «3 tardanzas = 1 falta» cambia el cómputo; con la falta justificada, Ana ya no tiene DPI.
        config(['academico.reglas.tardanzas_por_falta' => 1]);
        $this->assertSame(4, app(AsistenciaService::class)->resumen($this->asignacion)[$this->ana->id]['faltas_computables']);
        config(['academico.reglas.tardanzas_por_falta' => 0]);
        $primera = Sesion::orderBy('fecha')->firstOrFail();
        $this->put("/sesiones/{$primera->id}", ['fecha' => $primera->fecha->format('Y-m-d'), 'estados' => [$this->ana->id => 'justificada', $this->luis->id => 'presente']])->assertSessionHas('success');
        $this->assertFalse(app(AsistenciaService::class)->resumen($this->asignacion)[$this->ana->id]['dpi']);

        $this->get("/mis-cursos/{$this->asignacion->id}/asistencia")->assertOk()->assertSee('Sesiones (9)')->assertSee('22,2 %');
        $this->assertTrue(Auditoria::where('accion', 'corregir_asistencia')->exists());
    }

    public function test_fechas_validas_y_sin_repetir(): void
    {
        $this->actingAs($this->docente->user);
        $this->tomar(1, 'presente')->assertSessionHas('success');
        $this->tomar(1, 'falta')->assertSessionHas('error', fn ($m) => str_contains($m, 'Ya hay una sesión'));
        $this->tomar(-1, 'presente')->assertSessionHas('error', fn ($m) => str_contains($m, 'fecha futura'));
        $this->tomar(90, 'presente')->assertSessionHas('error', fn ($m) => str_contains($m, 'dentro del período'));
        $this->post("/mis-cursos/{$this->asignacion->id}/asistencia", ['fecha' => today()->format('Y-m-d'), 'estados' => [$this->ana->id => 'durmiendo']])->assertSessionHasErrors("estados.{$this->ana->id}");
        $this->assertSame(1, Sesion::count());
        $this->assertSame(2, Asistencia::count());
    }

    public function test_ra05_y_borrado_de_sesion(): void
    {
        $this->actingAs($this->docente->user)->tomar(2, 'falta');
        $sesion = Sesion::firstOrFail();

        $this->actingAs($this->docente()->user);
        $this->get("/mis-cursos/{$this->asignacion->id}/asistencia")->assertForbidden();
        $this->tomar(3, 'presente')->assertForbidden();
        $this->delete("/sesiones/{$sesion->id}")->assertForbidden();
        $this->actingAs($this->usuario(Rol::JEFE_ACADEMICO))->get("/mis-cursos/{$this->asignacion->id}/asistencia")->assertOk()->assertDontSee('Tomar asistencia');

        $this->asignacion->update(['estado' => EstadoAsignacion::CERRADA]);
        $this->actingAs($this->docente->user)->delete("/sesiones/{$sesion->id}")->assertForbidden();
        $this->asignacion->update(['estado' => EstadoAsignacion::ABIERTA]);
        $this->delete("/sesiones/{$sesion->id}")->assertSessionHas('success');
        $this->assertSame(0, Asistencia::count());
    }
}

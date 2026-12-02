<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A13: promedio y condición en la grilla, y registro auxiliar en PDF. */
class RegistroAuxiliarTest extends TestCase
{
    use RefreshDatabase;

    private Docente $docente;

    private Asignacion $asignacion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->docente = $this->docente();
        $programa = Programa::create(['nombre' => 'APSTI']);
        $periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => today()->subDays(60), 'fecha_fin' => today()->addDays(60), 'estado' => 'activo']);
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos', 'ciclo' => 3, 'horas' => 4]);
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
        $p = $this->asignacion->evaluaciones()->create(['nombre' => 'Práctica', 'peso' => 50]);
        $x = $this->asignacion->evaluaciones()->create(['nombre' => 'Examen', 'peso' => 50, 'orden' => 2]);
        foreach ([['70000001', 'Ana', 'Apaza', 12, 13], ['70000002', 'Luis', 'Ccori', 10, 11], ['70000003', 'Rosa', 'Huamán', 15, null]] as [$dni, $nombres, $apellidos, $n1, $n2]) {
            $e = Estudiante::create(compact('dni', 'nombres', 'apellidos') + ['programa_id' => $programa->id, 'ciclo_actual' => 3]);
            $m = Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $e->id, 'ciclo_matricula' => 3]);
            $m->calificaciones()->create(['evaluacion_id' => $p->id, 'nota' => $n1]);
            if ($n2 !== null) {
                $m->calificaciones()->create(['evaluacion_id' => $x->id, 'nota' => $n2]);
            }
        }
    }

    public function test_la_grilla_muestra_promedio_nota_final_y_condicion(): void
    {
        $this->actingAs($this->docente->user)->get("/mis-cursos/{$this->asignacion->id}/notas")->assertOk()
            ->assertSeeInOrder(['Apaza, Ana', '12,50', '13', 'Aprobado'])
            ->assertSeeInOrder(['Ccori, Luis', '10,50', '11', 'Desaprobado', 'puede recuperar'])
            ->assertSeeInOrder(['Huamán, Rosa', 'Pendiente', 'faltan 1']);
    }

    public function test_descarga_el_registro_auxiliar_en_pdf(): void
    {
        $this->actingAs($this->docente->user);
        $r = $this->get("/mis-cursos/{$this->asignacion->id}/registro.pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $r->getContent());
        $this->assertTrue(Auditoria::where('accion', 'descargar_registro')->exists());

        $this->actingAs($this->usuario(Rol::JEFE_ACADEMICO))->get("/mis-cursos/{$this->asignacion->id}/registro.pdf")->assertOk();
        $this->actingAs($this->docente()->user)->get("/mis-cursos/{$this->asignacion->id}/registro.pdf")->assertForbidden();
    }

    public function test_la_plantilla_del_pdf_tiene_los_datos(): void
    {
        $this->actingAs($this->docente->user);
        // dompdf comprime el texto: se revisa el HTML que se le pasa.
        Pdf::shouldReceive('loadView')->once()->withArgs(function ($vista, $datos) {
            $html = view($vista, $datos)->render();

            return str_contains($html, 'REGISTRO AUXILIAR DE EVALUACIÓN Y ASISTENCIA') && str_contains($html, 'Apaza, Ana')
                && str_contains($html, '12,50') && str_contains($html, '1 aprobado(s), 1 desaprobado(s), 0 DPI, 1 pendiente(s)');
        })->andReturnSelf();
        Pdf::shouldReceive('setPaper')->andReturnSelf();
        Pdf::shouldReceive('setOption')->andReturnSelf();
        Pdf::shouldReceive('stream')->andReturn(response('%PDF-'));

        $this->get("/mis-cursos/{$this->asignacion->id}/registro.pdf")->assertOk();
    }
}

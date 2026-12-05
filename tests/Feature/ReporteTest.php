<?php

namespace Tests\Feature;

use App\Enums\OrigenDato;
use App\Enums\Rol;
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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** RF-A17: consolidado de notas, carga docente y asistencia (pantalla, PDF y CSV). */
class ReporteTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;

    private Docente $docente;

    private Periodo $periodo;

    private Programa $programa;

    private Asignacion $bd;

    private Asignacion $redes;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->simularPadron(); // 7.6: al cerrar se pide la lista del curso a Matrícula
        Http::fake(['matricula.test/*' => Http::response(['data' => ['repetida' => false]], 201)]);
        config(['academico.matricula.url' => 'https://matricula.test/api/v1', 'academico.matricula.token' => 't', 'academico.reglas.carga_horaria_maxima' => 8]);
        $this->jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $this->docente = $this->docente(['apellidos' => 'Quispe']);
        $r = fn (int $ref) => ['origen' => OrigenDato::MATRICULA, 'ref_id' => $ref];
        $this->programa = Programa::create(['nombre' => 'APSTI'] + $r(1));
        $this->periodo = Periodo::create(['nombre' => '2026-2', 'fecha_inicio' => today()->subDays(90), 'fecha_fin' => today()->addDays(10), 'estado' => 'activo'] + $r(3));
        $bd = Curso::create(['programa_id' => $this->programa->id, 'nombre' => 'Base de datos', 'ciclo' => 1, 'horas' => 5] + $r(10));
        $redes = Curso::create(['programa_id' => $this->programa->id, 'nombre' => 'Redes', 'ciclo' => 1, 'horas' => 4] + $r(11));
        $this->bd = Asignacion::create(['periodo_id' => $this->periodo->id, 'curso_id' => $bd->id, 'docente_id' => $this->docente->id]);
        $this->redes = Asignacion::create(['periodo_id' => $this->periodo->id, 'curso_id' => $redes->id, 'docente_id' => $this->docente->id]);
        $this->bd->horarios()->create(['dia' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00', 'aula' => 'A1']);
        $evBd = $this->bd->evaluaciones()->create(['nombre' => 'Única', 'peso' => 100]);
        $evRedes = $this->redes->evaluaciones()->create(['nombre' => 'Única', 'peso' => 100]);
        // Ana: BD 15 y Redes 9. «=Ccori» prueba la protección contra fórmulas; solo lleva BD (8) y tiene 2 faltas de 2 → DPI.
        $sesion = $this->bd->sesiones()->create(['fecha' => today()->subDay(), 'tema' => 'Uno']);
        $sesion2 = $this->bd->sesiones()->create(['fecha' => today(), 'tema' => 'Dos']);
        foreach ([['01234567', 'Ana', 'Apaza', ['bd' => 15, 'redes' => 9]], ['76543210', 'Luis', '=Ccori', ['bd' => 8]]] as [$dni, $nombres, $apellidos, $notas]) {
            $e = Estudiante::create(['dni' => $dni, 'nombres' => $nombres, 'apellidos' => $apellidos, 'programa_id' => $this->programa->id, 'ciclo_actual' => 1]);
            foreach ($notas as $curso => $nota) {
                $m = Matriculado::create(['periodo_id' => $this->periodo->id, 'curso_id' => $curso === 'bd' ? $bd->id : $redes->id, 'estudiante_id' => $e->id, 'ciclo_matricula' => 1]);
                $m->calificaciones()->create(['evaluacion_id' => $curso === 'bd' ? $evBd->id : $evRedes->id, 'nota' => $nota]);
                if ($curso === 'bd') {
                    foreach ([$sesion, $sesion2] as $s) {
                        $s->asistencias()->create(['matriculado_id' => $m->id, 'estado' => $nombres === 'Ana' ? 'presente' : 'falta']);
                    }
                }
            }
        }
        // El acta de BD se aprueba (nota oficial); Redes queda provisional.
        $this->actingAs($this->docente->user)->post("/mis-cursos/{$this->bd->id}/cerrar");
        $this->actingAs($this->jefe)->patch('/actas/'.Acta::firstOrFail()->id.'/aprobar');
    }

    public function test_consolidado_de_notas_en_pantalla_y_csv(): void
    {
        $url = "/reportes/notas?periodo_id={$this->periodo->id}&programa_id={$this->programa->id}&ciclo=1";
        $this->actingAs($this->jefe)->get('/reportes')->assertOk()->assertSee('Consolidado de notas');
        // DPI de Luis en BD → 00 (oficial); Ana: 15 y 9 (provisional) → promedio 12, 1 desaprobado.
        $this->get($url)->assertOk()->assertSeeInOrder(['=Ccori, Luis', '00', 'NM', 'Apaza, Ana', '15', '09', '12,00', '1']);

        $csv = $this->get($url.'&formato=csv')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF".'DNI,Estudiante,"Base de datos","Redes (provisional)",Promedio', $csv);
        $this->assertStringContainsString('"=""01234567""","Apaza, Ana",15,9,12,1', $csv);
        $this->assertStringContainsString("\"'=Ccori, Luis\",0,NM,0,1", $csv);
        $this->assertTrue(Auditoria::where('accion', 'exportar_reporte')->exists());

        $this->get($url.'&formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_carga_docente_marca_el_exceso(): void
    {
        $otro = $this->docente(['apellidos' => 'Zapata']);
        $this->actingAs($this->jefe)->get("/reportes/carga-docente?periodo_id={$this->periodo->id}")->assertOk()
            ->assertSeeInOrder(['Quispe', 'Base de datos (A)', 'Redes (A)', '9', 'Excede el máximo', '2', 'Zapata', 'Sin cursos en el período']);
        $csv = $this->get("/reportes/carga-docente?periodo_id={$this->periodo->id}&formato=csv")->streamedContent();
        $this->assertStringContainsString('"Base de datos",A,APSTI,1,5,"Enviada a Matrícula",9,2,Sí', $csv);
        $this->assertStringContainsString($otro->nombreCompleto().'",'.$otro->condicion->label().',,,,,,"Sin cursos",0,0,No', $csv);
        $this->get("/reportes/carga-docente?periodo_id={$this->periodo->id}&formato=pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_asistencia_por_curso_con_dpi(): void
    {
        $this->actingAs($this->jefe)->get("/reportes/asistencia?periodo_id={$this->periodo->id}")->assertOk()
            ->assertSeeInOrder(['Base de datos (A)', '2', '2', '50 %', '0', '1', 'Redes (A)', '0', '1', '—']);
        $csv = $this->get("/reportes/asistencia?periodo_id={$this->periodo->id}&formato=csv")->streamedContent();
        $this->assertStringContainsString('"=""76543210""","\'=Ccori, Luis",2,0,0,2,0,100,Sí', $csv);
        $this->get("/reportes/asistencia?periodo_id={$this->periodo->id}&formato=pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_el_docente_no_ve_reportes(): void
    {
        $this->actingAs($this->docente->user)->get('/reportes')->assertForbidden();
        $this->get('/reportes/notas?formato=csv')->assertForbidden();
    }
}

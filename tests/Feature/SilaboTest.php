<?php

namespace Tests\Feature;

use App\Enums\EstadoSilabo;
use App\Enums\Rol;
use App\Mail\Aviso;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\Silabo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** RF-A07: el docente sube el sílabo de sus cursos (RA-05); el jefe lo aprueba u observa. */
class SilaboTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;

    private Docente $docente;

    private Asignacion $asignacion;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $this->docente = $this->docente(['apellidos' => 'Mamani']);
        $programa = Programa::create(['nombre' => 'APSTI']);
        $periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo']);
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos', 'ciclo' => 3, 'horas' => 6]);
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
    }

    private function pdf(string $nombre = 'silabo.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    public function test_el_docente_sube_y_el_jefe_aprueba(): void
    {
        $this->actingAs($this->docente->user)->get('/silabos')->assertOk()->assertSee('Mis sílabos')->assertSee('Base de datos')->assertSee('Sin sílabo');
        $this->post("/asignaciones/{$this->asignacion->id}/silabo", ['archivo' => $this->pdf('Silabo BD.pdf')])->assertSessionHas('success');

        $silabo = Silabo::firstOrFail();
        $this->assertSame(EstadoSilabo::PENDIENTE, $silabo->estado);
        $this->assertSame('Silabo BD.pdf', $silabo->nombre_original);
        Storage::disk('local')->assertExists($silabo->archivo);
        $this->assertStringStartsWith('silabos/2027-1/', $silabo->archivo);
        $this->get("/silabos/{$silabo->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->jefe)->get('/silabos?estado=pendiente')->assertOk()->assertSee('Mamani')->assertSee('Por revisar');
        $this->patch("/silabos/{$silabo->id}/aprobar")->assertSessionHas('success');
        $this->assertSame(EstadoSilabo::APROBADO, $silabo->refresh()->estado);
        $this->assertSame($this->jefe->id, $silabo->revisado_por);
        Mail::assertSent(Aviso::class, fn (Aviso $m) => $m->hasTo($this->docente->user->email) && str_contains($m->asunto, 'aprobado'));
        $this->assertTrue(Auditoria::where('accion', 'aprobar_silabo')->exists());

        // Aprobado: el docente ya no lo reemplaza.
        $this->actingAs($this->docente->user)->post("/asignaciones/{$this->asignacion->id}/silabo", ['archivo' => $this->pdf()])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'ya fue aprobado'));
    }

    public function test_observado_el_docente_lo_reemplaza_y_se_borra_el_anterior(): void
    {
        $this->actingAs($this->docente->user)->post("/asignaciones/{$this->asignacion->id}/silabo", ['archivo' => $this->pdf()]);
        $silabo = Silabo::firstOrFail();
        $primero = $silabo->archivo;

        $this->actingAs($this->jefe)->patch("/silabos/{$silabo->id}/observar", ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->patch("/silabos/{$silabo->id}/observar", ['motivo' => 'Falta la matriz de evaluación'])->assertSessionHas('success');
        $this->assertSame(EstadoSilabo::OBSERVADO, $silabo->refresh()->estado);
        Mail::assertSent(Aviso::class, fn (Aviso $m) => in_array('Observación: Falta la matriz de evaluación', $m->lineas, true));
        $this->patch("/silabos/{$silabo->id}/aprobar")->assertSessionHas('error');

        $this->actingAs($this->docente->user)->get('/silabos')->assertSee('Falta la matriz de evaluación')->assertSee('Reemplazar');
        $this->post("/asignaciones/{$this->asignacion->id}/silabo", ['archivo' => $this->pdf('v2.pdf')])->assertSessionHas('success');

        $silabo->refresh();
        $this->assertSame(EstadoSilabo::PENDIENTE, $silabo->estado);
        $this->assertNull($silabo->observacion);
        Storage::disk('local')->assertMissing($primero);
        Storage::disk('local')->assertExists($silabo->archivo);
        $this->assertSame(1, Silabo::count());
    }

    public function test_solo_pdf_real_y_hasta_10_mb(): void
    {
        $this->actingAs($this->docente->user);
        $url = "/asignaciones/{$this->asignacion->id}/silabo";

        $this->post($url, ['archivo' => UploadedFile::fake()->create('silabo.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')])->assertSessionHasErrors('archivo');
        $this->post($url, ['archivo' => UploadedFile::fake()->create('grande.pdf', 11 * 1024, 'application/pdf')])->assertSessionHasErrors('archivo');
        $this->post($url, ['archivo' => UploadedFile::fake()->createWithContent('falso.pdf', '<?php echo 1;')])->assertSessionHas('error', fn ($m) => str_contains($m, 'no es un PDF'));
        $this->assertSame(0, Silabo::count());
    }

    public function test_ra05_el_docente_no_toca_cursos_ajenos(): void
    {
        $otro = $this->docente();
        $this->actingAs($this->docente->user)->post("/asignaciones/{$this->asignacion->id}/silabo", ['archivo' => $this->pdf()]);
        $silabo = Silabo::firstOrFail();

        $this->actingAs($otro->user);
        $this->get('/silabos')->assertOk()->assertDontSee('Base de datos');
        $this->post("/asignaciones/{$this->asignacion->id}/silabo", ['archivo' => $this->pdf()])->assertForbidden();
        $this->get("/silabos/{$silabo->id}/pdf")->assertForbidden();
        $this->patch("/silabos/{$silabo->id}/aprobar")->assertForbidden();

        // El jefe no sube sílabos (los sube el docente).
        $this->actingAs($this->jefe)->post("/asignaciones/{$this->asignacion->id}/silabo", ['archivo' => $this->pdf()])->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Enums\EstadoActa;
use App\Enums\EstadoAsignacion;
use App\Enums\OrigenDato;
use App\Enums\Rol;
use App\Enums\TipoActa;
use App\Models\Acta;
use App\Models\Asignacion;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\Recuperacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** RF-A15 y RA-04: recuperación de los desaprobados con 10–12 y su acta. */
class RecuperacionTest extends TestCase
{
    use RefreshDatabase;

    private Docente $docente;

    private User $jefe;

    private Asignacion $asignacion;

    /** @var array<string, Matriculado> */
    private array $m = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->simularPadron(); // 7.6: al cerrar se pide la lista del curso a Matrícula
        Http::fake(['matricula.test/*' => Http::response(['data' => ['repetida' => false]], 201)]);
        config(['academico.matricula.url' => 'https://matricula.test/api/v1', 'academico.matricula.token' => 't']);
        $this->docente = $this->docente();
        $this->jefe = $this->usuario(Rol::JEFE_ACADEMICO);
        $r = fn (int $ref) => ['origen' => OrigenDato::MATRICULA, 'ref_id' => $ref];
        $programa = Programa::create(['nombre' => 'APSTI'] + $r(1));
        $periodo = Periodo::create(['nombre' => '2026-2', 'fecha_inicio' => today()->subDays(90), 'fecha_fin' => today()->addDays(10), 'estado' => 'activo'] + $r(3));
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos II', 'ciclo' => 3] + $r(13));
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
        $ev = $this->asignacion->evaluaciones()->create(['nombre' => 'Única', 'peso' => 100]);
        // Ana 16 aprueba; Luis 11 y Rosa 10 recuperan; Juan 8 no recupera (fuera del rango).
        foreach (['ana' => 16, 'luis' => 11, 'rosa' => 10, 'juan' => 8] as $nombre => $nota) {
            $e = Estudiante::create(['dni' => (string) (70000000 + $nota), 'nombres' => ucfirst($nombre), 'apellidos' => 'Prueba '.$nombre, 'programa_id' => $programa->id, 'ciclo_actual' => 3]);
            $this->m[$nombre] = Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $e->id, 'ciclo_matricula' => 3]);
            $this->m[$nombre]->calificaciones()->create(['evaluacion_id' => $ev->id, 'nota' => $nota]);
        }
        $this->actingAs($this->docente->user)->post("/mis-cursos/{$this->asignacion->id}/cerrar");
    }

    private function url(string $resto = ''): string
    {
        return "/mis-cursos/{$this->asignacion->id}/recuperacion{$resto}";
    }

    public function test_recuperacion_solo_con_el_acta_regular_aprobada_y_para_el_rango(): void
    {
        $this->actingAs($this->docente->user)->put($this->url(), ['notas' => [$this->m['luis']->id => 14]])->assertSessionHas('error', fn ($m) => str_contains($m, 'no está abierta'));

        $this->actingAs($this->jefe)->patch('/actas/'.Acta::firstOrFail()->id.'/aprobar');
        $this->assertSame(EstadoAsignacion::ENVIADA, $this->asignacion->refresh()->estado);

        $this->actingAs($this->docente->user)->get("/mis-cursos/{$this->asignacion->id}/actas")->assertOk()
            ->assertSee('Evaluación de recuperación')->assertSee('Prueba luis')->assertSee('Prueba rosa')->assertDontSee('Prueba juan');
        $this->put($this->url(), ['notas' => [$this->m['juan']->id => 14]])->assertSessionHas('error', fn ($m) => str_contains($m, 'con derecho'));
        $this->put($this->url(), ['notas' => [$this->m['luis']->id => '21']])->assertSessionHasErrors();
        $this->put($this->url(), ['notas' => [$this->m['luis']->id => '14', $this->m['rosa']->id => '']])->assertSessionHas('success');
        $this->assertSame(1, Recuperacion::count());
    }

    public function test_cierra_la_recuperacion_y_se_envia_como_acta_de_recuperacion(): void
    {
        $this->actingAs($this->jefe)->patch('/actas/'.Acta::firstOrFail()->id.'/aprobar');
        $this->actingAs($this->docente->user)->post($this->url('/cerrar'))->assertSessionHas('error', fn ($m) => str_contains($m, 'al menos una nota'));
        $this->put($this->url(), ['notas' => [$this->m['luis']->id => '14', $this->m['rosa']->id => '09']]);
        $this->post($this->url('/cerrar'))->assertSessionHas('success', fn ($m) => str_contains($m, 'ACTA-2026-2-13-A-REC1'));

        $acta = Acta::where('tipo', TipoActa::RECUPERACION->value)->firstOrFail();
        $this->assertSame([['70000011', 14, 'aprobado'], ['70000010', 9, 'desaprobado']], collect($acta->notas)->map(fn ($f) => [$f['dni'], $f['nota'], $f['condicion']])->all());
        // Con el acta de recuperación en curso ya no se cambian las notas.
        $this->put($this->url(), ['notas' => [$this->m['luis']->id => '15']])->assertSessionHas('error');

        $this->actingAs($this->jefe)->patch("/actas/{$acta->id}/aprobar")->assertSessionHas('success');
        $this->assertSame(EstadoActa::ENVIADA, $acta->refresh()->estado);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['tipo'] === 'recuperacion' && $r['codigo'] === 'ACTA-2026-2-13-A-REC1' && count($r['notas']) === 2);
    }

    public function test_otro_docente_no_registra_recuperacion(): void
    {
        $this->actingAs($this->jefe)->patch('/actas/'.Acta::firstOrFail()->id.'/aprobar');
        $this->actingAs($this->docente()->user)->put($this->url(), ['notas' => [$this->m['luis']->id => 14]])->assertForbidden();
        $this->actingAs($this->jefe)->put($this->url(), ['notas' => [$this->m['luis']->id => 14]])->assertForbidden();
    }
}

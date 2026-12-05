<?php

namespace Tests\Feature;

use App\Enums\EstadoActa;
use App\Enums\OrigenDato;
use App\Enums\Rol;
use App\Enums\TipoActa;
use App\Exceptions\ReglaNegocioException;
use App\Mail\Aviso;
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
use App\Services\Academico\EnvioActaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** RA-06: acta rectificatoria (solo el jefe, con motivo, sobre la nota vigente). */
class RectificatoriaTest extends TestCase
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
        foreach (['ana' => 16, 'luis' => 11] as $nombre => $nota) {
            $e = Estudiante::create(['dni' => (string) (70000000 + $nota), 'nombres' => ucfirst($nombre), 'apellidos' => 'Prueba '.$nombre, 'programa_id' => $programa->id, 'ciclo_actual' => 3]);
            $this->m[$nombre] = Matriculado::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'estudiante_id' => $e->id, 'ciclo_matricula' => 3]);
            $this->m[$nombre]->calificaciones()->create(['evaluacion_id' => $ev->id, 'nota' => $nota]);
        }
        $this->actingAs($this->docente->user)->post("/mis-cursos/{$this->asignacion->id}/cerrar");
        $this->actingAs($this->jefe)->patch('/actas/'.Acta::firstOrFail()->id.'/aprobar');
        // Luis rinde la recuperación con 14.
        $this->actingAs($this->docente->user)->put("/mis-cursos/{$this->asignacion->id}/recuperacion", ['notas' => [$this->m['luis']->id => 14]]);
        $this->post("/mis-cursos/{$this->asignacion->id}/recuperacion/cerrar");
        $this->actingAs($this->jefe)->patch('/actas/'.Acta::where('tipo', 'recuperacion')->firstOrFail()->id.'/aprobar');
    }

    private function url(): string
    {
        return "/asignaciones/{$this->asignacion->id}/rectificar";
    }

    public function test_el_jefe_rectifica_sobre_la_nota_vigente(): void
    {
        // La nota vigente de Luis es la de recuperación (14), no la regular (11).
        $this->actingAs($this->jefe)->get($this->url())->assertOk()->assertSeeInOrder(['Prueba luis', '14', 'ACTA-2026-2-13-A-REC1']);

        $this->post($this->url(), ['notas' => [$this->m['ana']->id => '16', $this->m['luis']->id => ''], 'motivo' => 'Error de transcripción'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'No cambió ninguna nota'));
        $this->post($this->url(), ['notas' => [$this->m['ana']->id => '17'], 'motivo' => 'corto'])->assertSessionHasErrors('motivo');

        $this->post($this->url(), ['notas' => [$this->m['ana']->id => '17', $this->m['luis']->id => ''], 'motivo' => 'Error de transcripción en el examen final'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'ACTA-2026-2-13-A-RECT1') && str_contains($m, 'enviada'));

        $acta = Acta::where('tipo', TipoActa::RECTIFICATORIA->value)->firstOrFail();
        $this->assertSame(EstadoActa::ENVIADA, $acta->estado);
        $this->assertSame($this->jefe->id, $acta->revisada_por);
        $this->assertSame([['70000016', 17]], collect($acta->notas)->map(fn ($f) => [$f['dni'], $f['nota']])->all());
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && $r['tipo'] === 'rectificatoria' && $r['notas'] === [['dni' => '70000016', 'nota' => 17]]);
        $this->assertTrue(Auditoria::where('accion', 'rectificar_acta')->where('detalle', 'like', '%70000016: 16 → 17%Motivo: Error de transcripción%')->exists());
        Mail::assertSent(Aviso::class, fn (Aviso $m) => $m->hasTo($this->docente->user->email) && str_contains($m->lineas[0], 'rectificatoria'));

        $this->get($this->url())->assertSeeInOrder(['Prueba ana', '17', 'ACTA-2026-2-13-A-RECT1']);
    }

    public function test_no_se_rectifica_ni_se_envia_fuera_de_orden_si_un_acta_anterior_no_llego(): void
    {
        // Simula que la regular y la de recuperación no llegaron a Matrícula (se cayó la conexión).
        Acta::query()->update(['estado' => EstadoActa::APROBADA->value]);
        [$regular, $recuperacion] = [Acta::where('tipo', 'regular')->firstOrFail(), Acta::where('tipo', 'recuperacion')->firstOrFail()];

        $this->actingAs($this->jefe)->post($this->url(), ['notas' => [$this->m['ana']->id => '17'], 'motivo' => 'Error de transcripción en el examen final'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, "el acta {$regular->codigo}") && str_contains($m, 'Envíela primero'));
        $this->assertSame(0, Acta::where('tipo', 'rectificatoria')->count());

        $this->expectsReglaNegocio(fn () => app(EnvioActaService::class)->enviar($recuperacion), "Primero debe enviarse el acta {$regular->codigo}");

        // El reintento programado las manda en orden: regular y luego recuperación.
        $r = app(EnvioActaService::class)->reenviarPendientes();
        $this->assertSame([2, 0], [$r['enviadas'], $r['errores']]);
        $this->assertSame(['regular', 'recuperacion'], collect(Http::recorded(fn (Request $r) => $r->method() === 'POST'))->map(fn ($par) => $par[0]['tipo'])->take(-2)->values()->all());
    }

    private function expectsReglaNegocio(callable $accion, string $mensaje): void
    {
        try {
            $accion();
            $this->fail('Se esperaba una ReglaNegocioException.');
        } catch (ReglaNegocioException $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }
    }

    public function test_solo_la_gestion_rectifica(): void
    {
        $this->actingAs($this->docente->user)->get($this->url())->assertForbidden();
        $this->post($this->url(), ['notas' => [$this->m['ana']->id => '20'], 'motivo' => 'Quiero subir la nota'])->assertForbidden();
        $this->assertSame(0, Acta::where('tipo', 'rectificatoria')->count());
    }
}

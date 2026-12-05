<?php

namespace Tests\Feature;

use App\Enums\EstadoAsignacion;
use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Evaluacion;
use App\Models\Periodo;
use App\Models\Programa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RF-A10 y RA-02: evaluaciones con pesos que no pasan de 100 %. */
class EvaluacionTest extends TestCase
{
    use RefreshDatabase;

    private Docente $docente;

    private Asignacion $asignacion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->docente = $this->docente();
        $programa = Programa::create(['nombre' => 'APSTI']);
        $periodo = Periodo::create(['nombre' => '2027-1', 'fecha_inicio' => '2027-03-15', 'fecha_fin' => '2027-07-30', 'estado' => 'activo']);
        $curso = Curso::create(['programa_id' => $programa->id, 'nombre' => 'Base de datos', 'ciclo' => 3, 'horas' => 4]);
        $this->asignacion = Asignacion::create(['periodo_id' => $periodo->id, 'curso_id' => $curso->id, 'docente_id' => $this->docente->id]);
    }

    private function url(string $resto = ''): string
    {
        return "/mis-cursos/{$this->asignacion->id}/evaluaciones{$resto}";
    }

    public function test_agrega_edita_y_controla_que_no_pase_de_100(): void
    {
        $this->actingAs($this->docente->user);
        $this->get($this->url())->assertOk()->assertSee('Todavía no hay evaluaciones')->assertSee('Suma de pesos: <b>0 %</b>', false);

        $this->post($this->url(), ['nombre' => '  Práctica   1 ', 'peso' => 40])->assertSessionHas('success');
        $this->post($this->url(), ['nombre' => 'Examen', 'peso' => 70])->assertSessionHas('error', fn ($m) => str_contains($m, 'sumarían 110 %') && str_contains($m, 'Disponible: 60 %'));
        $this->post($this->url(), ['nombre' => 'práctica 1', 'peso' => 10])->assertSessionHasErrors('nombre');
        $this->post($this->url(), ['nombre' => 'Examen', 'peso' => 0])->assertSessionHasErrors('peso');
        $this->post($this->url(), ['nombre' => 'Examen', 'peso' => 60])->assertSessionHas('success');

        $this->assertSame(['Práctica 1', 'Examen'], $this->asignacion->evaluaciones()->pluck('nombre')->all());
        $this->get($this->url())->assertSee('Suma de pesos: <b>100 %</b>', false)->assertSee('El promedio se calcula');

        $practica = Evaluacion::where('nombre', 'Práctica 1')->firstOrFail();
        $this->put("/evaluaciones/{$practica->id}", ['nombre' => 'Práctica 1', 'peso' => 50])->assertSessionHas('error', fn ($m) => str_contains($m, 'sumarían 110 %'));
        $this->put("/evaluaciones/{$practica->id}", ['nombre' => 'Prácticas', 'peso' => 30])->assertSessionHas('success');
        $this->assertSame(30, $practica->refresh()->peso);
        $this->assertTrue(Auditoria::where('accion', 'actualizar_evaluacion')->where('detalle', 'like', '%peso: 40 → 30%')->exists());

        $this->delete("/evaluaciones/{$practica->id}")->assertSessionHas('success');
        $this->assertSame(60, (int) $this->asignacion->evaluaciones()->sum('peso')); // MariaDB devuelve texto
    }

    public function test_plantilla_solo_si_no_hay_evaluaciones(): void
    {
        $this->actingAs($this->docente->user);
        $this->post($this->url('/plantilla'))->assertSessionHas('success');
        $this->assertSame([30, 30, 40], $this->asignacion->evaluaciones()->pluck('peso')->all());
        $this->post($this->url('/plantilla'))->assertSessionHas('error');
        $this->assertSame(3, Evaluacion::count());
    }

    public function test_ra05_solo_el_docente_del_curso_y_con_la_asignacion_abierta(): void
    {
        $this->actingAs($this->docente()->user);
        $this->get($this->url())->assertForbidden();
        $this->post($this->url(), ['nombre' => 'X', 'peso' => 10])->assertForbidden();

        $this->actingAs($this->usuario(Rol::JEFE_ACADEMICO));
        $this->get($this->url())->assertOk()->assertDontSee('Agregar');
        $this->post($this->url(), ['nombre' => 'X', 'peso' => 10])->assertForbidden();

        $this->asignacion->update(['estado' => EstadoAsignacion::CERRADA]);
        $this->actingAs($this->docente->user)->post($this->url(), ['nombre' => 'X', 'peso' => 10])->assertForbidden();
        $this->assertSame(0, Evaluacion::count());
    }
}

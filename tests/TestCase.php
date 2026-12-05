<?php

namespace Tests;

use App\Enums\Rol;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Matriculado;
use App\Models\Periodo;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /** @var (callable(list<array<string, mixed>>): mixed)|null cambia la respuesta de simularPadron() dentro de una prueba */
    protected $padron = null;

    protected function usuario(Rol $rol): User
    {
        return User::factory()->rol($rol)->create();
    }

    protected function docente(array $datos = []): Docente
    {
        static $n = 0;
        $n++;
        $usuario = User::factory()->rol(Rol::DOCENTE)->create();

        return $usuario->docente()->create($datos + [
            'dni' => str_pad((string) (40000000 + $n), 8, '0', STR_PAD_LEFT),
            'nombres' => 'Docente '.$n,
            'apellidos' => 'Prueba',
            'condicion' => 'contratado',
        ]);
    }

    /**
     * Fase 7.6: al cerrar las notas se pide a Matrícula la lista del curso. Este simulador responde con los
     * matriculados vigentes que ya hay en la base de prueba (la lista «no cambió»). Llamarlo ANTES de otros
     * Http::fake(): gana el primer patrón que coincide.
     *
     * Para simular altas, retiros o una caída, asignar $this->padron: recibe las filas y devuelve otras filas
     * o una respuesta (Http::response(...)).
     */
    protected function simularPadron(string $base = 'matricula.test/api/v1'): void
    {
        Http::fake([$base.'/periodos/*/matriculados*' => function (Request $r) {
            preg_match('#periodos/(\d+)/matriculados#', $r->url(), $m);
            $periodo = Periodo::where('ref_id', $m[1])->first();
            $curso = isset($r->data()['curso_id']) ? Curso::where('ref_id', $r->data()['curso_id'])->first() : null;
            $filas = Matriculado::with('estudiante.programa', 'curso')->vigentes()
                ->where('periodo_id', $periodo?->id)->when($curso, fn ($q) => $q->where('curso_id', $curso->id))->get()
                ->map(fn (Matriculado $x) => [
                    'curso_id' => $x->curso->ref_id, 'tipo' => $x->tipo?->value ?? 'regular', 'ciclo_matricula' => $x->ciclo_matricula,
                    'estudiante' => [
                        'id' => $x->estudiante->ref_id ?? 900000 + $x->estudiante->id, 'dni' => $x->estudiante->dni,
                        'nombres' => $x->estudiante->nombres, 'apellidos' => $x->estudiante->apellidos,
                        'programa_id' => $x->estudiante->programa->ref_id, 'ciclo_actual' => $x->estudiante->ciclo_actual,
                        'estado' => $x->estudiante->estado?->value ?? 'activo',
                    ],
                ])->values()->all();
            $filas = $this->padron ? ($this->padron)($filas) : $filas;
            if (! is_array($filas)) {
                return $filas;
            }

            return Http::response(['data' => $filas, 'meta' => ['pagina' => 1, 'ultima_pagina' => 1, 'total' => count($filas)]]);
        }]);
    }
}

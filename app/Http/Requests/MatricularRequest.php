<?php

namespace App\Http\Requests;

use App\Enums\TipoMatriculado;
use App\Models\Estudiante;
use App\Models\Periodo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** RF-A04: matrícula local (solo en períodos locales: los de Matrícula se llenan al sincronizar). */
class MatricularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periodo_id' => ['required', 'integer', Rule::exists('periodos', 'id')],
            'estudiante_id' => ['required', 'integer', Rule::exists('estudiantes', 'id')],
            'cursos' => ['required', 'array', 'min:1', 'max:12'],
            'cursos.*' => ['integer', 'distinct', Rule::exists('cursos', 'id')],
            'tipo' => ['array'],
            'tipo.*' => [Rule::enum(TipoMatriculado::class)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $periodo = Periodo::findOrFail($this->integer('periodo_id'));
            if ($periodo->esDeMatricula()) {
                $v->errors()->add('periodo_id', 'Este período viene del Sistema de Matrículas: matricule allá y sincronice.');
            }
            $estudiante = Estudiante::findOrFail($this->integer('estudiante_id'));
            $ajenos = $estudiante->programa->cursos()->whereIn('id', $this->input('cursos'))->count() !== count($this->input('cursos'));
            if ($ajenos) {
                $v->errors()->add('cursos', 'Solo puede matricular cursos del programa del estudiante.');
            }
        }];
    }

    public function messages(): array
    {
        return ['cursos.required' => 'Marque al menos un curso.'];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** RF-A05: curso → docente + sección. Las reglas RA-07 y RA-08 las aplica AsignacionService. */
class AsignacionRequest extends FormRequest
{
    public const SECCIONES = ['A', 'B', 'C', 'D'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['seccion' => strtoupper(trim((string) $this->input('seccion', 'A')))]);
    }

    public function rules(): array
    {
        return [
            // El curso solo se elige al crear; al editar se cambia el docente o la sección.
            'curso_id' => [Rule::requiredIf($this->isMethod('post')), 'nullable', 'integer', Rule::exists('cursos', 'id')],
            'docente_id' => ['required', 'integer', Rule::exists('docentes', 'id')],
            'seccion' => ['required', Rule::in(self::SECCIONES)],
        ];
    }

    public function messages(): array
    {
        return ['curso_id.required' => 'Elija el curso.', 'docente_id.required' => 'Elija el docente.', 'seccion.in' => 'La sección debe ser A, B, C o D.'];
    }
}

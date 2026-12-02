<?php

namespace App\Http\Requests;

use App\Enums\EstadoEstudiante;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EstudianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => preg_replace('/\D/', '', (string) $this->input('dni')),
            'nombres' => trim(preg_replace('/\s+/', ' ', (string) $this->input('nombres'))),
            'apellidos' => trim(preg_replace('/\s+/', ' ', (string) $this->input('apellidos'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'dni' => ['required', 'digits:8', Rule::unique('estudiantes', 'dni')->ignore($this->route('estudiante'))],
            'nombres' => ['required', 'string', 'max:100', "regex:/^[\pL\s'.-]+$/u"],
            'apellidos' => ['required', 'string', 'max:100', "regex:/^[\pL\s'.-]+$/u"],
            'programa_id' => ['required', 'integer', Rule::exists('programas', 'id')],
            'ciclo_actual' => ['required', 'integer', 'between:1,12'],
            'estado' => ['required', Rule::enum(EstadoEstudiante::class)],
        ];
    }

    public function messages(): array
    {
        return ['nombres.regex' => 'El nombre solo admite letras y espacios.', 'apellidos.regex' => 'Los apellidos solo admiten letras y espacios.', 'dni.unique' => 'Ya hay un estudiante con ese DNI.'];
    }

    public function attributes(): array
    {
        return ['dni' => 'DNI', 'programa_id' => 'programa', 'ciclo_actual' => 'ciclo'];
    }
}

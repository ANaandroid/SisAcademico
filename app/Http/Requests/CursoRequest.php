<?php

namespace App\Http\Requests;

use App\Models\Programa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $duracion = Programa::whereKey($this->integer('programa_id'))->value('duracion_ciclos') ?: 12;

        return [
            'programa_id' => ['required', 'integer', Rule::exists('programas', 'id')],
            'nombre' => ['required', 'string', 'max:150',
                Rule::unique('cursos', 'nombre')->where('programa_id', $this->integer('programa_id'))->where('ciclo', $this->integer('ciclo'))->ignore($this->route('curso'))],
            'ciclo' => ['required', 'integer', 'between:1,'.$duracion],
            'creditos' => ['required', 'integer', 'between:0,30'],
            'horas' => ['required', 'integer', 'between:1,40'],
            'activo' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['nombre.unique' => 'Ese curso ya existe en el mismo programa y ciclo.', 'ciclo.between' => 'El programa tiene :max ciclos.'];
    }

    public function attributes(): array
    {
        return ['programa_id' => 'programa', 'creditos' => 'créditos', 'horas' => 'horas semanales'];
    }
}

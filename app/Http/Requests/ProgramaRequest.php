<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150', Rule::unique('programas', 'nombre')->ignore($this->route('programa'))],
            'duracion_ciclos' => ['required', 'integer', 'between:1,12'],
            'activo' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['duracion_ciclos' => 'duración en ciclos'];
    }
}

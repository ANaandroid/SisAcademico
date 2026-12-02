<?php

namespace App\Http\Requests;

use App\Enums\EstadoAsistencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsistenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date'],
            'tema' => ['nullable', 'string', 'max:150'],
            'estados' => ['required', 'array', 'max:200'],
            'estados.*' => ['required', Rule::enum(EstadoAsistencia::class)],
        ];
    }

    public function messages(): array
    {
        return ['estados.required' => 'El curso no tiene estudiantes para tomar asistencia.'];
    }
}

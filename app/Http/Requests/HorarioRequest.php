<?php

namespace App\Http\Requests;

use App\Models\Horario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** RF-A06: un bloque del horario. Los cruces y la carga los valida HorarioService. */
class HorarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hora = ['required', 'date_format:H:i', 'after_or_equal:07:00', 'before_or_equal:22:30'];

        return [
            'dia' => ['required', 'integer', Rule::in(array_keys(Horario::DIAS))],
            'hora_inicio' => $hora,
            'hora_fin' => [...$hora, 'after:hora_inicio'],
            'aula' => ['required', 'string', 'max:30', 'regex:/^[\pL\d][\pL\d \-.]*$/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'hora_fin.after' => 'La hora de fin debe ser posterior a la de inicio.',
            'hora_inicio.after_or_equal' => 'Las clases van de 07:00 a 22:30.', 'hora_fin.before_or_equal' => 'Las clases van de 07:00 a 22:30.',
            'hora_inicio.before_or_equal' => 'Las clases van de 07:00 a 22:30.', 'hora_fin.after_or_equal' => 'Las clases van de 07:00 a 22:30.',
            'aula.regex' => 'Use solo letras, números, espacios, guiones o puntos (p. ej. «Lab. 2»).',
        ];
    }
}

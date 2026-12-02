<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** RF-A11: la grilla completa de notas (escala vigesimal 0–20, enteros). */
class NotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** «08» → «8» y se quitan espacios: así escriben las notas los docentes. */
    protected function prepareForValidation(): void
    {
        $notas = $this->input('notas');
        if (! is_array($notas)) {
            return;
        }
        array_walk_recursive($notas, function (&$valor) {
            $valor = is_string($valor) ? trim($valor) : $valor;
            if (is_string($valor) && preg_match('/^\d+$/', $valor)) {
                $valor = (string) (int) $valor;
            }
        });
        $this->merge(['notas' => $notas]);
    }

    public function rules(): array
    {
        return [
            'notas' => ['required', 'array', 'max:200'],
            'notas.*' => ['array', 'max:12'],
            'notas.*.*' => ['nullable', 'integer', 'between:'.config('academico.reglas.nota_minima').','.config('academico.reglas.nota_maxima')],
        ];
    }

    public function messages(): array
    {
        return [
            'notas.*.*.integer' => 'Las notas son números enteros de 0 a 20.',
            'notas.*.*.between' => 'Las notas son números enteros de 0 a 20.',
        ];
    }
}

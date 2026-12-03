<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecuperacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $notas = collect((array) $this->input('notas'))->map(fn ($v) => is_string($v) && preg_match('/^\s*\d+\s*$/', $v) ? (string) (int) $v : (is_string($v) ? trim($v) : $v));
        $this->merge(['notas' => $notas->all()]);
    }

    public function rules(): array
    {
        return [
            'notas' => ['required', 'array', 'max:200'],
            'notas.*' => ['nullable', 'integer', 'between:0,20'],
        ];
    }

    public function messages(): array
    {
        return ['notas.*.integer' => 'Las notas son números enteros de 0 a 20.', 'notas.*.between' => 'Las notas son números enteros de 0 a 20.'];
    }
}

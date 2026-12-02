<?php

namespace App\Http\Requests;

use App\Models\Evaluacion;
use Illuminate\Foundation\Http\FormRequest;

class EvaluacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nombre' => preg_replace('/\s+/', ' ', trim((string) $this->input('nombre')))]);
    }

    public function rules(): array
    {
        $evaluacion = $this->route('evaluacion');
        $asignacionId = $evaluacion?->asignacion_id ?? $this->route('asignacion')?->id;

        return [
            // Sin distinguir mayúsculas, igual en SQLite (pruebas) que en MySQL (producción).
            'nombre' => ['required', 'string', 'max:100', function (string $campo, mixed $valor, \Closure $fallar) use ($asignacionId, $evaluacion) {
                $repetido = Evaluacion::where('asignacion_id', $asignacionId)->whereRaw('LOWER(nombre) = ?', [mb_strtolower((string) $valor)])
                    ->when($evaluacion, fn ($q) => $q->whereKeyNot($evaluacion->id))->exists();
                if ($repetido) {
                    $fallar('Ya hay una evaluación con ese nombre en el curso.');
                }
            }],
            'peso' => ['required', 'integer', 'min:1', 'max:100'],
            'fecha' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return ['peso.min' => 'El peso va de 1 a 100 %.', 'peso.max' => 'El peso va de 1 a 100 %.'];
    }
}
